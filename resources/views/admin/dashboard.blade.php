@extends('layouts.admin')
@section('title', 'Admin dashboard')

@section('content')
<x-page-header title="Platform overview" :subtitle="now()->format('l, d M Y')" />

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-store" label="Live restaurants" :value="$stats['live']" color="green" :sub="$stats['restaurants'].' total registered'" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-hourglass-half" label="Pending approval" :value="$stats['pending']" color="yellow" :href="route('admin.restaurants.index', ['status' => 'pending'])" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-users" label="Customers" :value="$stats['customers']" color="blue" :sub="$stats['khata_accounts'].' khata accounts'" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-star" label="Reviews to moderate" :value="$stats['pending_reviews']" color="orange" :sub="$stats['reviews'].' total'" :href="route('admin.reviews.index')" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between"><span>Pending registrations</span><a href="{{ route('admin.restaurants.index', ['status' => 'pending']) }}" class="small fw-600">View all</a></div>
            <table class="table table-cards">
                <thead><tr><th>Restaurant</th><th>Owner</th><th>City</th><th>Registered</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @forelse ($pending as $r)
                    <tr>
                        <td class="td-main" data-label=""><a href="{{ route('admin.restaurants.show', $r) }}" class="text-reset">{{ $r->name }}</a><div class="small text-muted fw-normal">{{ $r->category?->name }}</div></td>
                        <td data-label="Owner">{{ $r->owner?->name }}</td>
                        <td data-label="City">{{ $r->city }}</td>
                        <td data-label="Registered">{{ $r->created_at->diffForHumans() }}</td>
                        <td class="text-end" data-label="">
                            <form method="POST" action="{{ route('admin.restaurants.status', $r) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve">
                                <button class="btn btn-sm btn-success" data-confirm="Approve {{ $r->name }}? It will go live immediately." data-confirm-style="primary" data-confirm-ok="Approve"><i class="fa-solid fa-check"></i> Approve</button></form>
                            <a href="{{ route('admin.restaurants.show', $r) }}" class="btn btn-sm btn-light">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="fa-circle-check" title="No pending registrations" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header">Growth (last 6 months)</div>
            <div class="card-body"><canvas id="growthChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Platform at a glance</div>
            <div class="card-body">
                <div class="kv"><span>Approved</span><strong>{{ $stats['approved'] }}</strong></div>
                <div class="kv"><span>Deactivated</span><strong>{{ $stats['inactive'] }}</strong></div>
                <div class="kv"><span>Rejected</span><strong>{{ $stats['rejected'] }}</strong></div>
                <div class="kv"><span>Restaurant owners</span><strong>{{ $stats['owners'] }}</strong></div>
                <div class="kv"><span>Tables with QR</span><strong>{{ $stats['tables'] }}</strong></div>
                <div class="kv"><span>QR reservations today</span><strong>{{ $stats['reservations_today'] }}</strong></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Notifications</span><a href="{{ route('admin.notifications') }}" class="small fw-600">All</a></div>
            <ul class="list-clean">
                @forelse ($notifications as $n)
                    <li class="p-3 border-bottom small"><a href="{{ $n->data['url'] ?? '#' }}" class="text-reset">
                        <div class="fw-700"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }} text-primary me-1"></i>{{ $n->data['title'] ?? '' }}</div>
                        <div class="text-muted">{{ $n->data['message'] ?? '' }}</div></a></li>
                @empty
                    <li class="p-3 small text-muted">No new notifications.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const g = @json($growth);
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('growthChart'), {
        type: 'line',
        data: { labels: g.labels, datasets: [
            { label: 'New restaurants', data: g.restaurants, borderColor: '#ff5a1f', backgroundColor: 'rgba(255,90,31,.12)', fill: true, tension: .35 },
            { label: 'New customers', data: g.customers, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.08)', fill: true, tension: .35 }
        ] },
        options: { plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
