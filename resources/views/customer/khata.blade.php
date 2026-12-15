@extends('layouts.public')
@section('title', 'My Khata')
@section('noindex', true)

@section('content')
<div class="container py-3" style="max-width:760px">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 mb-0">Hi, {{ $customer->name }} 👋</h1>
            <div class="small text-muted">{{ $customer->maskedMobile() }}</div>
        </div>
        <form method="POST" action="{{ route('customer.logout') }}">@csrf<button class="btn btn-light btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-4"><x-stat-card icon="fa-receipt" label="Total purchases" :value="money($accounts->sum('total_purchases'), false)" color="blue" class="flex-column text-center" /></div>
        <div class="col-4"><x-stat-card icon="fa-hand-holding-dollar" label="Total paid" :value="money($accounts->sum('total_paid'), false)" color="green" class="flex-column text-center" /></div>
        <div class="col-4"><x-stat-card icon="fa-scale-unbalanced" label="Balance due" :value="money($accounts->sum('balance'), false)" color="red" class="flex-column text-center" /></div>
    </div>

    <h2 class="h6 fw-800 mb-2">Your Khata accounts</h2>
    @forelse ($accounts as $a)
        <a href="{{ route('customer.khata.show', $a->id) }}" class="card card-hover p-3 mb-2 d-flex flex-row align-items-center gap-3 text-reset">
            <span class="avatar">@if ($a->restaurant->profile->logoUrl())<img src="{{ $a->restaurant->profile->logoUrl() }}" alt="">@else{{ mb_substr($a->restaurant->name, 0, 1) }}@endif</span>
            <div class="min-w-0 flex-fill">
                <div class="fw-700 text-truncate">{{ $a->restaurant->name }}</div>
                <div class="small text-muted">Purchases {{ money($a->total_purchases, false) }} · Paid {{ money($a->total_paid, false) }}</div>
            </div>
            <div class="text-end">
                <div class="{{ $a->balance > 0 ? 'money-neg' : 'money-pos' }}">{{ money($a->balance) }}</div>
                <div class="small-xs text-muted">{{ $a->balance > 0 ? 'due' : 'settled' }}</div>
            </div>
        </a>
    @empty
        <div class="card"><x-empty icon="fa-book" title="No Khata accounts yet" text="Scan the QR on your restaurant table and choose “Add to Khata” to open one." /></div>
    @endforelse
</div>
@endsection
