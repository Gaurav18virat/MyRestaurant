@extends('layouts.base')

@section('body_class', trim('has-bottom-nav '.View::yieldContent('page_class')))

@section('body')
    @unless (View::hasSection('hide_topbar'))
        <header class="mr-topbar">
            <nav class="container d-flex align-items-center py-2 gap-2">
                <a class="mr-brand me-auto" href="{{ route('home') }}">
                    <span class="logo"><i class="fa-solid fa-utensils"></i></span>
                    <span>{{ setting('site_name', 'MyRestaurant') }}</span>
                </a>
                <ul class="nav d-none d-lg-flex gap-1">
                    <li><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li><a class="nav-link {{ request()->routeIs('restaurants.*') ? 'active' : '' }}" href="{{ route('restaurants.index') }}">Restaurants</a></li>
                    <li><a class="nav-link {{ request()->routeIs('updates') ? 'active' : '' }}" href="{{ route('updates') }}">New Updates</a></li>
                    <li><a class="nav-link {{ request()->routeIs('scan') ? 'active' : '' }}" href="{{ route('scan') }}"><i class="fa-solid fa-qrcode me-1"></i>Scan</a></li>
                    <li><a class="nav-link {{ request()->routeIs('customer.*') ? 'active' : '' }}" href="{{ route('customer.khata') }}">My Khata</a></li>
                </ul>
                @auth('customer')
                    <a href="{{ route('favorites.index') }}" class="btn btn-light btn-icon" title="Favorites"><i class="fa-regular fa-heart"></i></a>
                @endauth
                <a href="{{ route('owner.login') }}" class="btn btn-sm btn-soft d-none d-sm-inline-flex"><i class="fa-solid fa-store"></i> For Restaurants</a>
            </nav>
        </header>
    @endunless

    <main>
        @yield('content')
    </main>

    <footer class="container text-center text-muted small py-4 d-none d-lg-block">
        © {{ date('Y') }} {{ setting('site_name', 'MyRestaurant') }} · <a href="{{ route('owner.register') }}">List your restaurant</a>
        @if (setting('support_email')) · <a href="mailto:{{ setting('support_email') }}">{{ setting('support_email') }}</a>@endif
    </footer>

    <nav class="bottom-nav" aria-label="Main">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><i class="fa-solid fa-house"></i>Home</a>
        <a href="{{ route('restaurants.index') }}" class="{{ request()->routeIs('restaurants.*', 'restaurant.show') ? 'active' : '' }}"><i class="fa-solid fa-magnifying-glass"></i>Search</a>
        <a href="{{ route('scan') }}" class="scan-btn"><span class="fab"><i class="fa-solid fa-qrcode"></i></span></a>
        <a href="{{ route('updates') }}" class="{{ request()->routeIs('updates') ? 'active' : '' }}"><i class="fa-solid fa-fire"></i>Updates</a>
        <a href="{{ route('customer.khata') }}" class="{{ request()->routeIs('customer.*', 'favorites.*') ? 'active' : '' }}"><i class="fa-solid fa-book"></i>Khata</a>
    </nav>
@endsection
