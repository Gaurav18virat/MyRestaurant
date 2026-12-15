@extends('layouts.public')
@section('title', 'Restaurants')

@section('content')
<div class="container py-3">
    <h1 class="h4 mb-3">Find a restaurant</h1>
    <form method="GET" class="card p-2 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group"><span class="input-group-text border-0 bg-transparent"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control border-0" placeholder="Name, area or city"></div>
            </div>
            <div class="col-6 col-md-3">
                <select name="city" class="form-select" onchange="this.form.submit()">
                    <option value="">All cities</option>
                    @foreach ($cities as $city)<option @selected(request('city') === $city)>{{ $city }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="sort" class="form-select" onchange="this.form.submit()">
                    <option value="">Recommended</option>
                    <option value="new" @selected(request('sort') === 'new')>Newest</option>
                    <option value="rating" @selected(request('sort') === 'rating')>Top rated</option>
                    <option value="name" @selected(request('sort') === 'name')>A–Z</option>
                </select>
            </div>
            <div class="col-12 col-md-2"><button class="btn btn-primary w-100">Search</button></div>
        </div>
        <input type="hidden" name="category" value="{{ request('category') }}">
    </form>

    <div class="chip-scroller mb-2">
        <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}" class="chip {{ request('category') ? '' : 'active' }}"><i class="fa-solid fa-utensils"></i> All</a>
        @foreach ($categories as $c)
            <a href="{{ request()->fullUrlWithQuery(['category' => $c->slug, 'page' => null]) }}" class="chip {{ request('category') === $c->slug ? 'active' : '' }}"><i class="fa-solid {{ $c->icon ?: 'fa-bowl-food' }}"></i> {{ $c->name }}</a>
        @endforeach
    </div>

    <p class="small text-muted mb-3">{{ $restaurants->total() }} {{ \Illuminate\Support\Str::plural('restaurant', $restaurants->total()) }} found</p>

    @if ($restaurants->count())
        <div class="row g-3">
            @foreach ($restaurants as $r)
                <div class="col-sm-6 col-lg-4 col-xl-3"><x-restaurant-card :restaurant="$r" :status="$statuses[$r->id] ?? null" /></div>
            @endforeach
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $restaurants->links() }}</div>
    @else
        <div class="card"><x-empty icon="fa-magnifying-glass" title="No restaurants match your search" text="Try a different name, city or category.">
            <a href="{{ route('restaurants.index') }}" class="btn btn-soft">Clear filters</a>
        </x-empty></div>
    @endif
</div>
@endsection
