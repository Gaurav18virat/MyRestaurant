@extends('layouts.owner')
@section('title', 'Earnings & Reports')

@section('content')
<x-page-header title="Earnings & Reports" :subtitle="'Private · '.$label">
    <a href="{{ route('owner.earnings.export', ['format' => 'pdf'] + request()->only('period', 'from', 'to')) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> PDF</a>
    <a href="{{ route('owner.earnings.export', ['format' => 'excel'] + request()->only('period', 'from', 'to')) }}" class="btn btn-light"><i class="fa-solid fa-file-excel text-success"></i> Excel</a>
    <form method="POST" action="{{ route('owner.finance.lock') }}">@csrf<button class="btn btn-dark" title="Lock now"><i class="fa-solid fa-lock"></i> Lock</button></form>
</x-page-header>

<div class="alert alert-dark d-flex gap-2 align-items-center small py-2"><i class="fa-solid fa-shield-halved"></i> Unlocked · auto-locks in about {{ $unlockMinutesLeft }} min. These figures are never shown on your public page.</div>

<div class="row g-3 mb-3">
    <div class="col-4"><x-stat-card icon="fa-sun" label="Today (received)" :value="money($headline['daily'], false)" color="orange" /></div>
    <div class="col-4"><x-stat-card icon="fa-calendar-week" label="This week (received)" :value="money($headline['weekly'], false)" color="blue" /></div>
    <div class="col-4"><x-stat-card icon="fa-calendar" label="This month (received)" :value="money($headline['monthly'], false)" color="green" /></div>
</div>

{{-- Period filter --}}
<form method="GET" class="card p-2 mb-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <div class="seg flex-fill">
            @foreach ($periods as $k => $v)
                @if ($k !== 'custom')<a href="{{ route('owner.earnings.index', ['period' => $k]) }}" class="{{ $period === $k ? 'active' : '' }}">{{ $v }}</a>@endif
            @endforeach
        </div>
        <input type="hidden" name="period" value="custom">
        <input type="date" name="from" value="{{ $period === 'custom' ? $start->toDateString() : '' }}" class="form-control" style="max-width:160px" required>
        <input type="date" name="to" value="{{ $period === 'custom' ? $end->toDateString() : '' }}" class="form-control" style="max-width:160px" required>
        <button class="btn btn-light {{ $period === 'custom' ? 'btn-dark text-white' : '' }}">Apply range</button>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-sack-dollar" label="Total collected" :value="money($summary['total_collected'], false)" color="green" sub="Cash + digital actually received" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-money-bill-wave" label="Cash received" :value="money($summary['cash_received'], false)" color="yellow" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-mobile-screen" label="Digital payments" :value="money($summary['digital_received'], false)" color="blue" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-book" label="Khata credit (not received)" :value="money($summary['khata_credit_sales'], false)" color="red" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-chart-simple" label="Total sales (incl. credit)" :value="money($summary['total_sales'], false)" color="purple" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-cash-register" label="Direct sales" :value="money($summary['direct_sales'], false)" color="orange" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-hand-holding-dollar" label="Khata payments collected" :value="money($summary['khata_collected'], false)" color="green" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-scale-unbalanced" label="Outstanding Khata (now)" :value="money($summary['outstanding_khata'], false)" color="dark" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Daily earnings — received vs credit</div>
            <div class="card-body"><canvas id="earnChart" height="140" aria-label="Daily earnings chart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <form class="card h-100" method="POST" action="{{ route('owner.earnings.store') }}">
            @csrf
            <div class="card-header"><i class="fa-solid fa-cash-register text-primary me-2"></i>Record a sale</div>
            <div class="card-body">
                <x-input name="amount" type="number" label="Amount" step="0.01" min="0.01" required prefix="{{ config('myrestaurant.currency_symbol') }}" />
                <label class="form-label">Payment</label>
                <div class="seg mb-3">
                    <input type="radio" class="btn-check" name="payment_method" id="pmC" value="cash" checked><label class="btn btn-light btn-sm flex-fill" for="pmC"><i class="fa-solid fa-money-bill"></i> Cash</label>
                    <input type="radio" class="btn-check" name="payment_method" id="pmD" value="digital"><label class="btn btn-light btn-sm flex-fill" for="pmD"><i class="fa-solid fa-mobile-screen"></i> Digital</label>
                </div>
                <x-input name="record_date" type="date" label="Date" :value="$today" required />
                <x-input name="description" label="Note (optional)" maxlength="255" placeholder="e.g. Table 4 dinner" />
                <button class="btn btn-primary w-100">Add sale</button>
                <div class="form-hint">Credit sales are added from the Khata Book, so unpaid amounts never count as received.</div>
            </div>
        </form>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Transactions in this period</div>
    <table class="table table-cards">
        <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Note</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse ($records as $r)
            <tr>
                <td class="td-main" data-label="">{{ $r->record_date->format('d M Y') }}</td>
                <td data-label="Type">{{ $r->typeLabel() }}</td>
                <td data-label="Method"><span class="badge badge-soft-{{ ['cash' => 'warning', 'digital' => 'info', 'credit' => 'danger'][$r->payment_method] }}">{{ ucfirst($r->payment_method) }}</span></td>
                <td data-label="Note" class="small text-muted">{{ $r->description }}</td>
                <td data-label="Amount" class="text-end {{ $r->is_received ? 'money-pos' : 'text-muted' }}">{{ money($r->amount) }}@unless ($r->is_received)<div class="small-xs">credit</div>@endunless</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty icon="fa-chart-line" title="No transactions in this period" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $records->links() }}</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const s = @json($series);
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('earnChart'), {
        type: 'bar',
        data: { labels: s.labels, datasets: [
            { label: 'Received', data: s.received, backgroundColor: '#16a34a', borderRadius: 6, maxBarThickness: 28 },
            { label: 'Khata credit', data: s.credit, backgroundColor: '#fca5a5', borderRadius: 6, maxBarThickness: 28 }
        ] },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true } } }
    });
});
</script>
@endpush
