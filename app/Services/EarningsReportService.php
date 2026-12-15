<?php

namespace App\Services;

use App\Models\EarningsRecord;
use App\Models\KhataAccount;
use App\Models\Restaurant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Financial reports. "Received" money (cash + digital: direct sales and khata
 * payments) is always kept separate from credit sales; unpaid khata balance is
 * never counted as earnings.
 */
class EarningsReportService
{
    public const PERIODS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'custom' => 'Custom Range',
    ];

    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    public function range(Restaurant $restaurant, string $period, ?string $from = null, ?string $to = null): array
    {
        $now = $restaurant->now();

        [$start, $end] = match ($period) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'custom' => [
                Carbon::parse($from ?: $now->copy()->startOfMonth()->toDateString())->startOfDay(),
                Carbon::parse($to ?: $now->toDateString())->endOfDay(),
            ],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $label = $start->isSameDay($end) ? $start->format('d M Y') : $start->format('d M Y').' – '.$end->format('d M Y');

        return [$start, $end, $label];
    }

    public function summary(Restaurant $restaurant, Carbon $start, Carbon $end): array
    {
        $rows = EarningsRecord::forRestaurant($restaurant)
            ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('entry_type, payment_method, SUM(amount) as total, COUNT(*) as cnt')
            ->groupBy('entry_type', 'payment_method')
            ->get();

        $sum = fn (callable $f) => (float) $rows->filter($f)->sum('total');

        $directCash = $sum(fn ($r) => $r->entry_type === 'direct_sale' && $r->payment_method === 'cash');
        $directDigital = $sum(fn ($r) => $r->entry_type === 'direct_sale' && $r->payment_method === 'digital');
        $khataSales = $sum(fn ($r) => $r->entry_type === 'khata_sale');
        $khataCash = $sum(fn ($r) => $r->entry_type === 'khata_payment' && $r->payment_method === 'cash');
        $khataDigital = $sum(fn ($r) => $r->entry_type === 'khata_payment' && $r->payment_method === 'digital');

        return [
            'total_sales' => $directCash + $directDigital + $khataSales,
            'direct_sales' => $directCash + $directDigital,
            'khata_credit_sales' => $khataSales,
            'cash_received' => $directCash + $khataCash,
            'digital_received' => $directDigital + $khataDigital,
            'khata_collected' => $khataCash + $khataDigital,
            'total_collected' => $directCash + $directDigital + $khataCash + $khataDigital,
            'outstanding_khata' => (float) KhataAccount::forRestaurant($restaurant)->sum('balance'),
            'transactions' => (int) $rows->sum('cnt'),
        ];
    }

    /** Daily series for charts: received vs credit per day. */
    public function dailySeries(Restaurant $restaurant, Carbon $start, Carbon $end): array
    {
        $rows = EarningsRecord::forRestaurant($restaurant)
            ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('record_date, is_received, SUM(amount) as total')
            ->groupBy('record_date', 'is_received')
            ->get();

        $labels = $received = $credit = [];
        $days = min(92, $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        for ($i = 0; $i < $days; $i++) {
            $d = $start->copy()->addDays($i)->toDateString();
            $labels[] = Carbon::parse($d)->format('d M');
            $received[] = round((float) $rows->filter(fn ($r) => Carbon::parse($r->record_date)->toDateString() === $d && $r->is_received)->sum('total'), 2);
            $credit[] = round((float) $rows->filter(fn ($r) => Carbon::parse($r->record_date)->toDateString() === $d && ! $r->is_received)->sum('total'), 2);
        }

        return compact('labels', 'received', 'credit');
    }

    /** Quick cards on the earnings page: today / this week / this month (received only). */
    public function headline(Restaurant $restaurant): array
    {
        $now = $restaurant->now();
        $received = fn (Carbon $s) => (float) EarningsRecord::forRestaurant($restaurant)->where('is_received', true)
            ->whereBetween('record_date', [$s->toDateString(), $now->toDateString()])->sum('amount');

        return [
            'daily' => $received($now->copy()),
            'weekly' => $received($now->copy()->startOfWeek()),
            'monthly' => $received($now->copy()->startOfMonth()),
        ];
    }

    public function records(Restaurant $restaurant, Carbon $start, Carbon $end): Collection
    {
        return EarningsRecord::forRestaurant($restaurant)
            ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('record_date')->orderByDesc('id')->get();
    }
}
