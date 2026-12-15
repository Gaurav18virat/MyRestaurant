@extends('layouts.public')
@section('title', 'Discover restaurants & today\'s menu')

@section('content')
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge badge-soft-primary mb-3"><i class="fa-solid fa-fire me-1"></i> Fresh menus, updated daily</span>
                <h1 class="fw-800 mb-3">What's cooking <span class="text-primary">today?</span></h1>
                <p class="text-muted mb-4 col-lg-10">{{ setting('tagline') }}</p>
                <form action="{{ route('restaurants.index') }}" method="GET" class="search-box" role="search">
                    <i class="fa-solid fa-magnifying-glass text-muted ms-3"></i>
                    <input type="search" name="q" class="form-control" placeholder="Search restaurants, area…" aria-label="Search">
                    @if ($cities->count())
                        <span class="divider d-none d-sm-block"></span>
                        <select name="city" class="form-select d-none d-sm-block" style="max-width:170px" aria-label="City">
                            <option value="">All cities</option>
                            @foreach ($cities as $city)<option>{{ $city }}</option>@endforeach
                        </select>
                    @endif
                    <button class="btn btn-primary px-3 px-sm-4"><span class="d-none d-sm-inline">Search</span><i class="fa-solid fa-arrow-right d-sm-none"></i></button>
                </form>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="card p-3">
                    <div class="d-flex gap-3 align-items-center">
                        <div class="table-badge" style="width:84px;height:84px;border-radius:24px"><small>Table</small><strong style="font-size:2rem">4</strong></div>
                        <div>
                            <div class="fw-800">Scan. Sit. Enjoy.</div>
                            <div class="small text-muted">Scan the QR on your table to reserve it instantly and see today's specials.</div>
                            <a href="{{ route('scan') }}" class="btn btn-sm btn-soft mt-2"><i class="fa-solid fa-qrcode"></i> Open scanner</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    @if ($categories->count())
        <div class="chip-scroller mt-3">
            <a href="{{ route('restaurants.index') }}" class="chip active"><i class="fa-solid fa-utensils"></i> All</a>
            @foreach ($categories as $c)
                <a href="{{ route('restaurants.index', ['category' => $c->slug]) }}" class="chip"><i class="fa-solid {{ $c->icon ?: 'fa-bowl-food' }}"></i> {{ $c->name }}</a>
            @endforeach
        </div>
    @endif

    @if ($featured->count())
        <div class="section-title">
            <h2><i class="fa-solid fa-crown text-warning me-2"></i>Featured restaurants</h2>
            <a href="{{ route('restaurants.index') }}" class="small fw-700">See all</a>
        </div>
        <div class="h-scroll">
            @foreach ($featured as $r)
                <x-restaurant-card :restaurant="$r" :status="$statuses[$r->id] ?? null" />
            @endforeach
        </div>
    @endif

    <div class="section-title">
        <h2>Recently added</h2>
        <a href="{{ route('restaurants.index', ['sort' => 'new']) }}" class="small fw-700">See all</a>
    </div>
    @if ($recent->count())
        <div class="row g-3">
            @foreach ($recent as $r)
                <div class="col-sm-6 col-lg-3"><x-restaurant-card :restaurant="$r" :status="$statuses[$r->id] ?? null" /></div>
            @endforeach
        </div>
    @else
        <div class="card"><x-empty icon="fa-store" title="No restaurants yet" text="Restaurants will appear here as soon as they're approved." /></div>
    @endif

    <div class="section-title">
        <h2><i class="fa-solid fa-fire text-primary me-2"></i>New updates</h2>
        <a href="{{ route('updates') }}" class="small fw-700">View all</a>
    </div>
    @include('public.partials.updates-list', ['updates' => $updates])

    <div class="card mt-4 overflow-hidden" style="background:linear-gradient(135deg,#15171c,#2b2f38);color:#fff">
        <div class="card-body d-md-flex align-items-center gap-4 p-4">
            <div class="flex-fill">
                <h3 class="h5 text-white mb-1">Own a restaurant?</h3>
                <p class="mb-3 mb-md-0 opacity-75">Publish your daily menu, take QR table reservations and run your Khata Book — free.</p>
            </div>
            <a href="{{ route('owner.register') }}" class="btn btn-primary">List your restaurant <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</div>
@endsection
