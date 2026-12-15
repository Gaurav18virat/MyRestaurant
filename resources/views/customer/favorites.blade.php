@extends('layouts.public')
@section('title', 'Favorites')
@section('noindex', true)

@section('content')
<div class="container py-3">
    <h1 class="h4 mb-3"><i class="fa-solid fa-heart text-danger me-2"></i>Your favorites</h1>
    @if ($restaurants->count())
        <div class="row g-3">
            @foreach ($restaurants as $r)
                <div class="col-sm-6 col-lg-3"><x-restaurant-card :restaurant="$r" :status="$statuses[$r->id] ?? null" /></div>
            @endforeach
        </div>
    @else
        <div class="card"><x-empty icon="fa-heart" title="No favorites yet" text="Tap the heart on any restaurant page to save it here.">
            <a href="{{ route('restaurants.index') }}" class="btn btn-primary">Explore restaurants</a>
        </x-empty></div>
    @endif
</div>
@endsection
