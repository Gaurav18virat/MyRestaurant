@extends('layouts.public')
@section('title', 'Khata · '.$account->restaurant->name)
@section('noindex', true)

@section('content')
<div class="container py-3" style="max-width:760px">
    <a href="{{ route('customer.khata') }}" class="small fw-600"><i class="fa-solid fa-arrow-left me-1"></i>All accounts</a>
    <h1 class="h4 mt-2 mb-3">{{ $account->restaurant->name }}</h1>

    <div class="card p-3 mb-3">
        <div class="kv"><span>Total purchases</span><strong>{{ money($account->total_purchases) }}</strong></div>
        <div class="kv"><span>Total paid</span><strong class="money-pos">{{ money($account->total_paid) }}</strong></div>
        <div class="kv"><span>Remaining balance</span><strong class="{{ $account->balance > 0 ? 'money-neg' : 'money-pos' }} fs-5">{{ money($account->balance) }}</strong></div>
    </div>

    <h2 class="h6 fw-800">Monthly history</h2>
    <div class="card mb-3">
        <table class="table table-cards">
            <thead><tr><th>Month</th><th class="text-end">Purchases</th><th class="text-end">Paid</th><th class="text-end">Net</th></tr></thead>
            <tbody>
                @forelse ($monthly as $m)
                    <tr>
                        <td class="td-main" data-label="">{{ $m['month'] }}</td>
                        <td data-label="Purchases" class="text-end">{{ money($m['purchases']) }}</td>
                        <td data-label="Paid" class="text-end money-pos">{{ money($m['paid']) }}</td>
                        <td data-label="Net" class="text-end">{{ money($m['net']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty icon="fa-calendar" title="No transactions yet" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="h6 fw-800">Transactions</h2>
    <div class="card">
        <ul class="list-clean">
            @forelse ($ledger as $row)
                <li class="d-flex gap-3 align-items-center p-3 border-bottom">
                    <span class="ic {{ $row['type'] === 'purchase' ? 'ic-blue' : 'ic-green' }} rounded-3 d-grid" style="width:38px;height:38px;place-items:center"><i class="fa-solid {{ $row['type'] === 'purchase' ? 'fa-receipt' : 'fa-indian-rupee-sign' }}"></i></span>
                    <div class="min-w-0 flex-fill">
                        <div class="fw-600 text-truncate">{{ $row['description'] }}</div>
                        <div class="small-xs text-muted">{{ $row['date']->format('d M Y') }}</div>
                    </div>
                    <div class="text-end">
                        <div class="{{ $row['type'] === 'purchase' ? '' : 'money-pos' }} fw-700">{{ $row['type'] === 'purchase' ? '+'.money($row['debit']) : '−'.money($row['credit']) }}</div>
                        <div class="small-xs text-muted">Bal {{ money($row['balance']) }}</div>
                    </div>
                </li>
            @empty
                <li><x-empty icon="fa-receipt" title="No transactions yet" /></li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
