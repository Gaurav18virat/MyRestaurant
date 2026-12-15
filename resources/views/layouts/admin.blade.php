@extends('layouts.base')

@section('noindex', true)
@section('theme_color', '#15171c')

@php
    $admin = auth('admin')->user();
    $unread = $admin->unreadNotifications()->count();
    $pendingCount = $admin->hasPermission('manage_restaurants') ? \App\Models\Restaurant::where('status', 'pending')->count() : 0;
    $pendingReviews = $admin->hasPermission('manage_reviews') ? \App\Models\Review::where('status', 'pending')->count() : 0;
    $nav = [
        'Overview' => [
            ['admin.dashboard', 'fa-gauge-high', 'Dashboard', 'admin.dashboard', null],
            ['admin.statistics', 'fa-chart-line', 'Statistics', 'admin.statistics', 'view_reports'],
        ],
        'Platform' => [
            ['admin.restaurants.index', 'fa-store', 'Restaurants', 'admin.restaurants.*', 'manage_restaurants', $pendingCount],
            ['admin.customers.index', 'fa-users', 'Customers', 'admin.customers.*', 'manage_customers'],
            ['admin.reviews.index', 'fa-star', 'Reviews', 'admin.reviews.*', 'manage_reviews', $pendingReviews],
            ['admin.categories.index', 'fa-layer-group', 'Categories', 'admin.categories.*', 'manage_categories'],
        ],
        'Configuration' => [
            ['admin.themes.index', 'fa-palette', 'Default Themes', 'admin.themes.*', 'manage_themes'],
            ['admin.settings.edit', 'fa-sliders', 'Platform Settings', 'admin.settings.*', 'manage_settings'],
            ['admin.admins.index', 'fa-user-shield', 'Admins & Permissions', 'admin.admins.*', 'super'],
        ],
        'Security' => [
            ['admin.logs.audit', 'fa-clipboard-list', 'Audit Logs', 'admin.logs.audit', 'view_reports'],
            ['admin.logs.logins', 'fa-right-to-bracket', 'Login Activity', 'admin.logs.logins', 'view_reports'],
        ],
    ];
    $can = fn ($perm) => $perm === null || ($perm === 'super' ? $admin->isSuperAdmin() : $admin->hasPermission($perm));
@endphp

@section('body')
<div class="panel-shell">
    <aside class="panel-sidebar" aria-label="Admin navigation">
        <div class="brand"><span class="logo"><i class="fa-solid fa-utensils"></i></span> Admin</div>
        <div class="nav-scroll">
            @foreach ($nav as $section => $items)
                @php $visible = array_filter($items, fn ($i) => $can($i[4])); @endphp
                @if ($visible)
                    <div class="nav-section">{{ $section }}</div>
                    @foreach ($visible as $item)
                        <a class="nav-item {{ request()->routeIs($item[3]) ? 'active' : '' }}" href="{{ route($item[0]) }}">
                            <i class="fa-solid {{ $item[1] }}"></i> {{ $item[2] }}
                            @if (! empty($item[5]))<span class="count">{{ $item[5] }}</span>@endif
                        </a>
                    @endforeach
                @endif
            @endforeach
            <div class="nav-section">Public</div>
            <a class="nav-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Customer website</a>
        </div>
        <div class="user-box d-flex align-items-center gap-2">
            <a href="{{ route('admin.account') }}" class="min-w-0 flex-fill text-decoration-none">
                <div class="text-white fw-600 text-truncate">{{ $admin->name }}</div>
                <div class="small-xs text-truncate" style="color:#9ca3af">{{ $admin->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</div>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf
                <button class="btn btn-icon btn-sm text-white" style="background:rgba(255,255,255,.08)" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></button>
            </form>
        </div>
    </aside>
    <div class="panel-backdrop"></div>

    <div class="panel-main has-bottom-nav">
        <header class="panel-topbar">
            <button class="btn btn-light btn-icon d-lg-none" data-sidebar-toggle aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
            <div class="fw-700 text-truncate">@yield('title', 'Dashboard')</div>
            <div class="ms-auto">
                <a href="{{ route('admin.notifications') }}" class="btn btn-light btn-icon position-relative" title="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    @if ($unread)<span class="position-absolute top-0 start-100 translate-middle badge bg-danger">{{ $unread }}</span>@endif
                </a>
            </div>
        </header>
        <div class="panel-content">
            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </div>
    </div>
</div>

<nav class="bottom-nav" aria-label="Admin quick navigation">
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="fa-solid fa-gauge-high"></i>Home</a>
    @if ($can('manage_restaurants'))<a href="{{ route('admin.restaurants.index') }}" class="{{ request()->routeIs('admin.restaurants.*') ? 'active' : '' }}"><i class="fa-solid fa-store"></i>Restaurants</a>@endif
    @if ($can('manage_customers'))<a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}"><i class="fa-solid fa-users"></i>Customers</a>@endif
    @if ($can('view_reports'))<a href="{{ route('admin.statistics') }}" class="{{ request()->routeIs('admin.statistics') ? 'active' : '' }}"><i class="fa-solid fa-chart-line"></i>Reports</a>@endif
    <a href="#" data-sidebar-toggle><i class="fa-solid fa-ellipsis"></i>More</a>
</nav>
@endsection
