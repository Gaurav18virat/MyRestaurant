<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\EarningsRecord;
use App\Models\KhataAccount;
use App\Models\KhataPayment;
use App\Models\KhataTransaction;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Khata Book (customer credit ledger).
 *
 * Rules:
 *  - one Customer per mobile number platform-wide; one KhataAccount per (restaurant, customer)
 *  - purchases and payments are separate rows; payments are never overwritten
 *  - account totals are recalculated from the ledger inside the same transaction
 *  - every purchase also writes a "khata_sale" earnings row (credit, NOT received);
 *    every payment writes a "khata_payment" earnings row (received)
 */
class KhataService
{
    /** Find-or-create a customer by mobile and attach them to the restaurant's khata. */
    public function openAccount(Restaurant $restaurant, string $name, string $mobile, string $type = 'regular'): KhataAccount
    {
        $mobile = normalize_mobile($mobile);
        if (! preg_match('/^[6-9]\d{9}$/', $mobile)) {
            throw new InvalidArgumentException('Please enter a valid 10-digit mobile number.');
        }

        return DB::transaction(function () use ($restaurant, $name, $mobile, $type) {
            $customer = Customer::withTrashed()->where('mobile', $mobile)->lockForUpdate()->first();
            if (! $customer) {
                $customer = Customer::create(['name' => trim($name), 'mobile' => $mobile]);
            } elseif ($customer->trashed()) {
                $customer->restore();
            }

            $account = KhataAccount::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'customer_id' => $customer->id],
                ['customer_type' => $type]
            );

            if ($account->wasRecentlyCreated) {
                AuditLogger::log('khata.account_opened', $account, [], ['customer_id' => $customer->id], $restaurant->id);
            }

            return $account;
        });
    }

    /**
     * Record a credit purchase, optionally with an immediate partial payment.
     */
    public function addPurchase(KhataAccount $account, array $data, User $by): KhataTransaction
    {
        $amount = round((float) $data['amount'], 2);
        $paid = round((float) ($data['amount_paid'] ?? 0), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Purchase amount must be greater than zero.');
        }
        if ($paid < 0 || $paid > $amount) {
            throw new InvalidArgumentException('Amount paid cannot be more than the bill amount.');
        }

        return DB::transaction(function () use ($account, $data, $by, $amount, $paid) {
            $account = KhataAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();

            $txn = KhataTransaction::create([
                'restaurant_id' => $account->restaurant_id,
                'khata_account_id' => $account->id,
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'],
                'amount' => $amount,
                'created_by' => $by->id,
            ]);

            EarningsRecord::create([
                'restaurant_id' => $account->restaurant_id,
                'entry_type' => 'khata_sale',
                'payment_method' => 'credit',
                'is_received' => false,
                'amount' => $amount,
                'record_date' => $data['transaction_date'],
                'description' => 'Khata: '.$data['description'],
                'khata_transaction_id' => $txn->id,
                'created_by' => $by->id,
            ]);

            if ($paid > 0) {
                $this->createPayment($account, [
                    'amount' => $paid,
                    'payment_date' => $data['transaction_date'],
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'note' => 'Paid at purchase',
                ], $by, $txn->id);
            }

            $this->recalculate($account);
            AuditLogger::log('khata.purchase_added', $txn, [], ['amount' => $amount, 'paid' => $paid]);

            return $txn;
        });
    }

    public function recordPayment(KhataAccount $account, array $data, User $by): KhataPayment
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($account, $data, $by, $amount) {
            $account = KhataAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $this->recalculate($account);
            if ($amount > (float) $account->balance) {
                throw new InvalidArgumentException('Payment ('.money($amount).') is more than the outstanding balance ('.money($account->balance).').');
            }

            $payment = $this->createPayment($account, $data + ['amount' => $amount], $by);
            $this->recalculate($account);
            AuditLogger::log('khata.payment_recorded', $payment, [], ['amount' => $amount, 'method' => $payment->payment_method]);

            return $payment;
        });
    }

    /**
     * Permitted edits on a purchase: date, description, amount. Old values are audited.
     */
    public function updatePurchase(KhataTransaction $txn, array $data, string $reason): KhataTransaction
    {
        return DB::transaction(function () use ($txn, $data, $reason) {
            $account = KhataAccount::whereKey($txn->khata_account_id)->lockForUpdate()->firstOrFail();
            $txn = KhataTransaction::whereKey($txn->id)->lockForUpdate()->firstOrFail();

            $paidAgainst = (float) $txn->payments()->sum('amount');
            if ((float) $data['amount'] < $paidAgainst) {
                throw new InvalidArgumentException('Amount cannot be less than what was already paid at purchase ('.money($paidAgainst).').');
            }

            $old = $txn->only(['transaction_date', 'description', 'amount']);
            $old['transaction_date'] = $txn->transaction_date->toDateString();
            $txn->update([
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'],
                'amount' => round((float) $data['amount'], 2),
            ]);

            EarningsRecord::where('khata_transaction_id', $txn->id)->where('entry_type', 'khata_sale')->update([
                'amount' => $txn->amount,
                'record_date' => $txn->transaction_date,
                'description' => 'Khata: '.$txn->description,
            ]);

            $this->recalculate($account);
            $new = ['transaction_date' => $txn->transaction_date->toDateString(), 'description' => $txn->description, 'amount' => (string) $txn->amount, 'reason' => $reason];
            AuditLogger::log('khata.purchase_edited', $txn, $old, $new);

            return $txn;
        });
    }

    public function recalculate(KhataAccount $account): KhataAccount
    {
        $purchases = (float) KhataTransaction::where('khata_account_id', $account->id)->sum('amount');
        $paid = (float) KhataPayment::where('khata_account_id', $account->id)->sum('amount');
        $account->forceFill([
            'total_purchases' => $purchases,
            'total_paid' => $paid,
            'balance' => round($purchases - $paid, 2),
        ])->save();

        return $account;
    }

    /**
     * Combined chronological ledger with running balance.
     *
     * @return Collection<int, array>
     */
    public function ledger(KhataAccount $account, ?string $from = null, ?string $to = null): Collection
    {
        $purchases = $account->transactions()->get()->map(fn ($t) => [
            'date' => $t->transaction_date, 'type' => 'purchase', 'description' => $t->description,
            'debit' => (float) $t->amount, 'credit' => 0.0, 'model' => $t, 'sort' => $t->created_at,
        ]);
        $payments = $account->payments()->get()->map(fn ($p) => [
            'date' => $p->payment_date, 'type' => 'payment',
            'description' => 'Payment ('.ucfirst($p->payment_method).')'.($p->note ? ' – '.$p->note : ''),
            'debit' => 0.0, 'credit' => (float) $p->amount, 'model' => $p, 'sort' => $p->created_at,
        ]);

        $balance = 0.0;

        return $purchases->concat($payments)
            ->sortBy(fn ($r) => $r['date']->format('Ymd').$r['sort']->format('YmdHis').($r['type'] === 'purchase' ? '0' : '1'))
            ->values()
            ->map(function ($r) use (&$balance) {
                $balance += $r['debit'] - $r['credit'];
                $r['balance'] = round($balance, 2);

                return $r;
            })
            ->filter(fn ($r) => (! $from || $r['date']->toDateString() >= $from) && (! $to || $r['date']->toDateString() <= $to))
            ->values();
    }

    /** Month-wise totals: [['month' => 'Dec 2026', 'purchases' => .., 'paid' => .., 'net' => ..], ...] */
    public function monthlySummary(KhataAccount $account): Collection
    {
        $rows = [];
        foreach ($account->transactions()->get() as $t) {
            $k = $t->transaction_date->format('Y-m');
            $rows[$k]['purchases'] = ($rows[$k]['purchases'] ?? 0) + (float) $t->amount;
        }
        foreach ($account->payments()->get() as $p) {
            $k = $p->payment_date->format('Y-m');
            $rows[$k]['paid'] = ($rows[$k]['paid'] ?? 0) + (float) $p->amount;
        }
        krsort($rows);

        return collect($rows)->map(fn ($r, $k) => [
            'key' => $k,
            'month' => Carbon::createFromFormat('Y-m-d', $k.'-01')->format('M Y'),
            'purchases' => $r['purchases'] ?? 0,
            'paid' => $r['paid'] ?? 0,
            'net' => ($r['purchases'] ?? 0) - ($r['paid'] ?? 0),
        ])->values();
    }

    private function createPayment(KhataAccount $account, array $data, User $by, ?int $txnId = null): KhataPayment
    {
        $payment = KhataPayment::create([
            'restaurant_id' => $account->restaurant_id,
            'khata_account_id' => $account->id,
            'khata_transaction_id' => $txnId,
            'payment_date' => $data['payment_date'],
            'amount' => $data['amount'],
            'payment_method' => in_array($data['payment_method'] ?? 'cash', ['cash', 'digital'], true) ? $data['payment_method'] : 'cash',
            'note' => $data['note'] ?? null,
            'created_by' => $by->id,
        ]);

        EarningsRecord::create([
            'restaurant_id' => $account->restaurant_id,
            'entry_type' => 'khata_payment',
            'payment_method' => $payment->payment_method,
            'is_received' => true,
            'amount' => $payment->amount,
            'record_date' => $payment->payment_date,
            'description' => 'Khata payment',
            'khata_payment_id' => $payment->id,
            'created_by' => $by->id,
        ]);

        return $payment;
    }
}
