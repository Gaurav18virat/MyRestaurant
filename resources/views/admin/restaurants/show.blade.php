@extends('layouts.admin')
@section('title', $restaurant->name)

@php $p = $restaurant->profile; @endphp

@section('content')
<x-page-header :title="$restaurant->name" :subtitle="$restaurant->category?->name.' · '.$restaurant->city">
    <a href="{{ route('admin.restaurants.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i></a>
    <a href="{{ route('admin.restaurants.edit', $restaurant) }}" class="btn btn-light"><i class="fa-solid fa-pen"></i> Edit</a>
    @if ($restaurant->isPubliclyVisible())<a href="{{ route('restaurant.show', $restaurant->slug) }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-eye"></i> Public page</a>@endif
</x-page-header>

<div class="card mb-3 overflow-hidden">
    <div style="height:160px;background:linear-gradient(135deg,#ffb38f,#ff5a1f)">@if ($p->coverUrl())<img src="{{ $p->coverUrl() }}" class="w-100 h-100" style="object-fit:cover" alt="">@endif</div>
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <span class="avatar" style="width:64px;height:64px;margin-top:-48px;border:3px solid #fff">@if ($p->logoUrl())<img src="{{ $p->logoUrl() }}" alt="">@else{{ mb_substr($restaurant->name, 0, 1) }}@endif</span>
        <div class="flex-fill">
            <x-status-badge :status="$restaurant->statusLabel()" />
            @if ($restaurant->is_featured)<span class="badge badge-soft-warning"><i class="fa-solid fa-crown"></i> Featured</span>@endif
            <span class="small text-muted ms-2">Registered {{ $restaurant->created_at->format('d M Y') }}@if ($restaurant->approved_at) · approved {{ $restaurant->approved_at->format('d M Y') }}@endif</span>
            @if ($restaurant->status === 'rejected' && $restaurant->rejection_reason)<div class="small text-danger mt-1">Rejection reason: {{ $restaurant->rejection_reason }}</div>@endif
        </div>
        <div class="d-flex flex-wrap gap-2">@include('admin.restaurants.partials.status-actions', ['r' => $restaurant])</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-header">Owner & contact</div><div class="card-body">
            <div class="kv"><span>Owner</span><strong>{{ $restaurant->owner?->name }}</strong></div>
            <div class="kv"><span>Email</span><span>{{ $restaurant->owner?->email }}</span></div>
            <div class="kv"><span>Mobile</span><span>{{ $restaurant->owner?->mobile }}</span></div>
            <div class="kv"><span>Owner last login</span><span>{{ $restaurant->owner?->last_login_at?->diffForHumans() ?? 'Never' }}</span></div>
            <div class="kv"><span>Address</span><span class="text-end">{{ $restaurant->address }}, {{ $restaurant->city }}</span></div>
            <div class="kv"><span>Timezone</span><span>{{ $restaurant->timezone }}</span></div>
            <div class="kv"><span>Map location</span><span>@if ($p->hasLocation())<a href="{{ $p->directionsUrl() }}" target="_blank">{{ $p->latitude }}, {{ $p->longitude }}</a>@else — @endif</span></div>
            <div class="kv"><span>Currently</span><span>{{ $openStatus['label'] }} · {{ $openStatus['detail'] }}</span></div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-header">Activity</div><div class="card-body">
            <div class="row g-2">
                @foreach (['menu_items_count' => ['Regular menu items', 'fa-book-open'], 'daily_menu_items_count' => ['Daily menu items', 'fa-calendar-day'], 'tables_count' => ['Tables', 'fa-chair'], 'offers_count' => ['Offers', 'fa-tags'], 'reviews_count' => ['Reviews', 'fa-star'], 'khata_accounts_count' => ['Khata customers', 'fa-book']] as $k => [$l, $i])
                    <div class="col-6"><div class="p-2 rounded-3 bg-light"><i class="fa-solid {{ $i }} text-primary me-1"></i><strong>{{ $restaurant->$k }}</strong> <span class="small text-muted">{{ $l }}</span></div></div>
                @endforeach
            </div>
            <div class="mt-3 small">Average rating: <strong>{{ $avgRating ?: '—' }}</strong></div>
            <div class="form-hint mt-2"><i class="fa-solid fa-lock me-1"></i>Restaurant earnings and khata details are private to the owner.</div>
        </div></div>
    </div>
    @if ($p->description)
        <div class="col-12"><div class="card"><div class="card-header">Description</div><div class="card-body small" style="white-space:pre-line">{{ $p->description }}</div></div></div>
    @endif
</div>

@include('admin.restaurants.partials.reject-modal')
@endsection
