@extends('layouts.owner')
@section('title', 'Dashboard')

@section('content')
<x-page-header :title="'Hello, '.auth()->user()->name" :subtitle="$restaurant->name.' · '.$restaurant->now()->format('l, d M Y')">
    @if ($restaurant->isOperational())
        <a href="{{ route('owner.daily-menu.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add today's item</a>
    @else
        <a href="{{ route('owner.profile.edit') }}" class="btn btn-primary"><i class="fa-solid fa-pen"></i> Complete profile</a>
    @endif
</x-page-header>

<div class="card p-3 mb-3 d-flex flex-row align-items-center gap-3">
    <span class="open-pill {{ $openStatus['is_open'] ? 'open' : 'closed' }}"><span class="status-dot {{ $openStatus['is_open'] ? 'bg-success' : 'bg-danger' }}"></span>{{ $openStatus['label'] }}</span>
    <span class="small text-muted flex-fill">{{ $openStatus['detail'] }} @if ($openStatus['reason'])· {{ $openStatus['reason'] }}@endif</span>
    @if ($restaurant->isOperational())<a href="{{ route('owner.hours.edit') }}" class="btn btn-sm btn-light">Manage hours</a>@endif
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-calendar-day" label="Today's menu items" :value="$stats['today_items']" :href="route('owner.daily-menu.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-chair" label="Tables in use" :value="$stats['tables_busy'].' / '.$stats['tables']" color="blue" :href="route('owner.tables.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-book" label="Khata outstanding" :value="money($stats['outstanding'], false)" color="red" :sub="$stats['khata_customers'].' customers'" :href="route('owner.khata.index')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-star" label="Average rating" :value="$stats['reviews'] ? $stats['avg_rating'].' ★' : '–'" color="yellow" :sub="$stats['reviews'].' reviews'" :href="route('owner.reviews.index')" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-chair text-primary me-2"></i>Live table status</span>
                <span class="small text-muted fw-normal"><span class="status-dot bg-success"></span>auto-refresh</span>
            </div>
            <div class="card-body">
                @if ($tables->isEmpty())
                    <x-empty icon="fa-chair" title="No tables yet" text="Add tables to generate QR codes customers can scan to reserve.">
                        @if ($restaurant->isOperational())<a href="{{ route('owner.tables.index') }}" class="btn btn-soft">Add tables</a>@endif
                    </x-empty>
                @else
                    <div class="row g-2" id="liveTables">
                        @foreach ($tables as $t)
                            <div class="col-4 col-md-3">
                                <div class="table-tile {{ $t->status }} p-2 text-center" data-table-id="{{ $t->id }}">
                                    <div class="num">{{ $t->table_number }}</div>
                                    <div class="small-xs fw-700 text-uppercase mt-1 status-text">{{ $t->status }}</div>
                                    <div class="small-xs text-muted text-truncate name-text">{{ $t->activeReservation?->customer_name ?: ' ' }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="text-end mt-3"><a href="{{ route('owner.tables.index') }}" class="small fw-700">Manage tables →</a></div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Quick actions</div>
            <div class="card-body d-grid gap-2">
                <a href="{{ route('owner.daily-menu.index') }}" class="btn btn-light justify-content-start"><i class="fa-solid fa-calendar-day text-primary"></i> Update today's menu</a>
                <a href="{{ route('owner.khata.index') }}" class="btn btn-light justify-content-start"><i class="fa-solid fa-book text-primary"></i> Khata Book</a>
                <a href="{{ route('owner.offers.create') }}" class="btn btn-light justify-content-start"><i class="fa-solid fa-tags text-primary"></i> Create an offer</a>
                <a href="{{ route('owner.earnings.index') }}" class="btn btn-light justify-content-start"><i class="fa-solid fa-lock text-primary"></i> Earnings & Reports</a>
            </div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Notifications</span><a href="{{ route('owner.notifications') }}" class="small fw-600">All</a></div>
            <ul class="list-clean">
                @forelse ($notifications as $n)
                    <li class="p-3 border-bottom small">
                        <div class="fw-700"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }} text-primary me-1"></i>{{ $n->data['title'] ?? '' }}</div>
                        <div class="text-muted">{{ $n->data['message'] ?? '' }}</div>
                    </li>
                @empty
                    <li class="p-3 small text-muted">You're all caught up.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

@if ($recentReviews->count())
    <div class="card mt-3">
        <div class="card-header">Recent reviews</div>
        <div class="row g-0">
            @foreach ($recentReviews as $rv)
                <div class="col-md-6 col-xl-3 p-3 border-bottom">
                    <div class="d-flex justify-content-between"><strong class="small">{{ $rv->customer_name }}</strong><x-status-badge :status="$rv->status" /></div>
                    <x-stars :rating="$rv->rating" class="small" />
                    <div class="small fw-600 mt-1">{{ $rv->title }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection

@if ($restaurant->isOperational() && $tables->count())
@push('scripts')
<script>
$(function () {
    const poll = () => $.getJSON(@json(route('owner.tables.status'))).done(r => {
        r.tables.forEach(t => {
            const $tile = $('[data-table-id="' + t.id + '"]');
            if (!$tile.length) return;
            if (!$tile.hasClass(t.status)) {
                $tile.removeClass('available reserved occupied').addClass(t.status + ' flash');
                setTimeout(() => $tile.removeClass('flash'), 2500);
                if (t.status === 'reserved' && t.source === 'qr') toast(t.label + ' reserved via QR' + (t.customer_name ? ' by ' + t.customer_name : ''), 'info');
            }
            $tile.find('.status-text').text(t.status);
            $tile.find('.name-text').text(t.customer_name || ' ');
        });
    });
    setInterval(poll, 15000);
});
</script>
@endpush
@endif
