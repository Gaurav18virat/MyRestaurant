<?php

namespace App\Http\Controllers\Owner;

use App\Models\AuditLog;
use App\Models\KhataAccount;
use App\Models\KhataTransaction;
use App\Models\TableReservation;
use App\Services\KhataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

class KhataController extends OwnerController
{
    public const SECTIONS = [
        'all' => 'All Customers',
        'regular' => 'Regular Customers',
        'monthly' => 'Monthly Customers',
        'outstanding' => 'Outstanding Payments',
        'paid' => 'Fully Paid',
    ];

    public function __construct(private KhataService $khata)
    {
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant();
        $section = array_key_exists($request->section, self::SECTIONS) ? $request->section : 'all';
        $base = KhataAccount::forRestaurant($restaurant);

        $accounts = (clone $base)->with('customer')
            ->when($section === 'regular', fn ($q) => $q->where('customer_type', 'regular'))
            ->when($section === 'monthly', fn ($q) => $q->where('customer_type', 'monthly'))
            ->when($section === 'outstanding', fn ($q) => $q->where('balance', '>', 0))
            ->when($section === 'paid', fn ($q) => $q->where('balance', '<=', 0)->where('total_purchases', '>', 0))
            ->when($request->q, function ($q, $s) {
                $digits = preg_replace('/\D/', '', $s);
                $q->whereHas('customer', fn ($c) => $c->where(fn ($w) => $w->where('name', 'like', '%'.$s.'%')
                    ->when($digits !== '', fn ($w) => $w->orWhere('mobile', 'like', '%'.$digits.'%'))));
            })
            ->orderByDesc('balance')->orderByDesc('updated_at')
            ->paginate(20)->withQueryString();

        $monthStart = $restaurant->now()->startOfMonth()->toDateString();

        return view('owner.khata.index', [
            'accounts' => $accounts,
            'section' => $section,
            'sections' => self::SECTIONS,
            'totals' => [
                'customers' => (clone $base)->count(),
                'outstanding' => (float) (clone $base)->sum('balance'),
                'month_purchases' => (float) KhataTransaction::forRestaurant($restaurant)->where('transaction_date', '>=', $monthStart)->sum('amount'),
                'month_paid' => (float) \App\Models\KhataPayment::forRestaurant($restaurant)->where('payment_date', '>=', $monthStart)->sum('amount'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'max:15'],
            'customer_type' => ['required', 'in:regular,monthly'],
        ]);

        try {
            $account = $this->khata->openAccount($this->restaurant(), $data['name'], $data['mobile'], $data['customer_type']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['mobile' => $e->getMessage()])->withInput();
        }

        $msg = $account->wasRecentlyCreated ? 'Khata account opened.' : 'This customer already has a khata account — opened it.';

        return redirect()->route('owner.khata.show', $account)->with('success', $msg);
    }

    public function show(Request $request, KhataAccount $account)
    {
        $account->load('customer');
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();

        return view('owner.khata.show', [
            'account' => $account,
            'ledger' => $this->khata->ledger($account, $from, $to)->reverse()->values(),
            'monthly' => $this->khata->monthlySummary($account),
            'audits' => AuditLog::where('auditable_type', (new KhataTransaction)->getMorphClass())
                ->whereIn('auditable_id', $account->transactions()->pluck('id'))
                ->where('action', 'khata.purchase_edited')->with('user')->latest('created_at')->limit(20)->get(),
            'today' => $this->restaurant()->today(),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function update(Request $request, KhataAccount $account)
    {
        $data = $request->validate([
            'customer_type' => ['required', 'in:regular,monthly'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $account->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Account details saved.');
    }

    public function purchase(Request $request, KhataAccount $account)
    {
        $data = $request->validate([
            'transaction_date' => ['required', 'date', 'before_or_equal:'.$this->restaurant()->now()->addDay()->toDateString()],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'amount_paid' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'payment_method' => ['nullable', 'in:cash,digital'],
        ], ['amount_paid.lte' => 'Amount paid cannot be more than the bill.']);

        try {
            $this->khata->addPurchase($account, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Purchase of '.money($data['amount']).' added.');
    }

    public function payment(Request $request, KhataAccount $account)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date', 'before_or_equal:'.$this->restaurant()->now()->addDay()->toDateString()],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'payment_method' => ['required', 'in:cash,digital'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->khata->recordPayment($account, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment_amount' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Payment of '.money($data['amount']).' recorded.');
    }

    public function updateTransaction(Request $request, KhataTransaction $transaction)
    {
        $data = $request->validate([
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ], ['reason.required' => 'Please give a reason for this correction (kept in the audit history).']);

        try {
            $this->khata->updatePurchase($transaction, $data, $data['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transaction corrected. The change is recorded in the audit history.');
    }

    public function ledgerPdf(Request $request, KhataAccount $account)
    {
        $account->load('customer', 'restaurant.profile');
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();

        $pdf = Pdf::loadView('pdf.khata-ledger', [
            'account' => $account,
            'ledger' => $this->khata->ledger($account, $from, $to),
            'monthly' => $this->khata->monthlySummary($account),
            'from' => $from,
            'to' => $to,
        ])->setPaper('a4');

        return $pdf->download(Str::slug($account->customer->name).'-khata-ledger.pdf');
    }

    /** Customer management: khata customers + recent QR guests of this restaurant only. */
    public function customers(Request $request)
    {
        $restaurant = $this->restaurant();

        return view('owner.customers', [
            'accounts' => KhataAccount::forRestaurant($restaurant)->with('customer')
                ->when($request->q, fn ($q, $s) => $q->whereHas('customer', fn ($c) => $c->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('mobile', 'like', "%$s%"))))
                ->latest()->paginate(20)->withQueryString(),
            'guests' => TableReservation::forRestaurant($restaurant)->whereNotNull('customer_name')
                ->selectRaw('customer_name, COUNT(*) as visits, MAX(reserved_at) as last_visit')
                ->groupBy('customer_name')->orderByDesc('last_visit')->limit(20)->get(),
        ]);
    }
}
