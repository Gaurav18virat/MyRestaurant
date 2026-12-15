@extends('layouts.admin')
@section('title', 'Statistics')

@section('content')
<x-page-header title="Platform statistics" />

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-store" label="Restaurants" :value="$stats['restaurants']" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-users" label="Customers" :value="$stats['customers']" color="blue" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-star" label="Reviews" :value="$stats['reviews']" color="yellow" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-chair" label="Tables" :value="$stats['tables']" color="purple" /></div>
</div>

<div class="card mb-3">
    <div class="card-header">12-month growth</div>
    <div class="card-body"><canvas id="growth12" height="100"></canvas></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Live restaurants by category</div><div class="card-body">
            @foreach ($byCategory as $c)<div class="kv"><span>{{ $c->name }}</span><strong>{{ $c->restaurants_count }}</strong></div>@endforeach
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Top cities</div><div class="card-body">
            @forelse ($byCity as $c)<div class="kv"><span>{{ $c->city }}</span><strong>{{ $c->c }}</strong></div>@empty<div class="small text-muted">No data</div>@endforelse
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Top rated</div><div class="card-body">
            @forelse ($topRated as $r)<div class="kv"><span class="text-truncate me-2">{{ $r->name }}</span><strong>{{ number_format($r->rating, 1) }} ★ <span class="small text-muted">({{ $r->reviews_count }})</span></strong></div>@empty<div class="small text-muted">No reviews yet</div>@endforelse
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const g = @json($growth);
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('growth12'), {
        type: 'bar',
        data: { labels: g.labels, datasets: [
            { label: 'Restaurants', data: g.restaurants, backgroundColor: '#ff5a1f', borderRadius: 6 },
            { label: 'Customers', data: g.customers, backgroundColor: '#93c5fd', borderRadius: 6 }
        ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
