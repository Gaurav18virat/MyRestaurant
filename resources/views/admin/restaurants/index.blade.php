@extends('layouts.admin')
@section('title', 'Restaurants')

@section('content')
<x-page-header title="Restaurants" subtitle="Approve registrations and control what's visible on the public website." />

<div class="seg mb-3">
    <a href="{{ route('admin.restaurants.index') }}" class="{{ ! request('status') ? 'active' : '' }}">All <span class="text-muted">{{ $counts['all'] }}</span></a>
    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'deactivated' => 'Deactivated', 'rejected' => 'Rejected', 'featured' => 'Featured'] as $k => $v)
        <a href="{{ route('admin.restaurants.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $v }} @isset($counts[$k])<span class="text-muted">{{ $counts[$k] }}</span>@endisset</a>
    @endforeach
</div>

<form method="GET" class="card p-2 mb-3">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="row g-2">
        <div class="col-md-7"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, city, owner email"></div>
        <div class="col-8 col-md-3"><select name="category" class="form-select"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-4 col-md-2"><button class="btn btn-dark w-100">Filter</button></div>
    </div>
</form>

<div class="card">
    <table class="table table-cards">
        <thead><tr><th>Restaurant</th><th>Owner</th><th>City</th><th>Status</th><th>Rating</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($restaurants as $r)
            <tr>
                <td class="td-main" data-label="">
                    <a href="{{ route('admin.restaurants.show', $r) }}" class="d-flex gap-2 align-items-center text-reset">
                        <span class="avatar">@if ($r->profile->logoUrl())<img src="{{ $r->profile->logoUrl() }}" alt="">@else{{ mb_substr($r->name, 0, 1) }}@endif</span>
                        <span><span class="d-block">{{ $r->name }} @if ($r->is_featured)<i class="fa-solid fa-crown text-warning small"></i>@endif</span><span class="small text-muted fw-normal">{{ $r->category?->name }}</span></span>
                    </a>
                </td>
                <td data-label="Owner"><div>{{ $r->owner?->name }}</div><div class="small text-muted">{{ $r->owner?->email }}</div></td>
                <td data-label="City">{{ $r->city }}</td>
                <td data-label="Status"><x-status-badge :status="$r->statusLabel()" /></td>
                <td data-label="Rating">{{ $r->rating ? number_format($r->rating, 1).' ★' : '—' }}</td>
                <td class="text-end" data-label="">
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="Actions"><i class="fa-solid fa-ellipsis"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4">
                            <li><a class="dropdown-item" href="{{ route('admin.restaurants.show', $r) }}"><i class="fa-solid fa-eye me-2"></i>View</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.restaurants.edit', $r) }}"><i class="fa-solid fa-pen me-2"></i>Edit</a></li>
                            @include('admin.restaurants.partials.status-actions', ['r' => $r, 'asDropdown' => true])
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="fa-store" title="No restaurants found" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $restaurants->links() }}</div>

@include('admin.restaurants.partials.reject-modal')
@endsection
