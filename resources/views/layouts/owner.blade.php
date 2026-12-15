@extends('layouts.base')

@section('noindex', true)

@php
    $owner = auth('web')->user();
    $restaurant = $owner->restaurant;
    $live = $restaurant?->isOperational();
    $unread = $owner->unreadNotifications()->count();
    $activeOrders = $live ? \App\Models\Order::forRestaurant($restaurant)->open()->count() : 0;
    $nav = [
        'Overview' => [
            ['owner.dashboard', 'fa-gauge-high', 'Dashboard', 'owner.dashboard'],
            ['owner.profile.edit', 'fa-store', 'Restaurant Profile', 'owner.profile.*'],
        ],
        'Orders' => [
            ['owner.orders.index', 'fa-bell-concierge', 'Table Orders', 'owner.orders.*', true],
        ],
        'Menu' => [
            ['owner.daily-menu.index', 'fa-calendar-day', "Today's Menu", 'owner.daily-menu.*', true],
            ['owner.menu.index', 'fa-book-open', 'Regular Menu', 'owner.menu.*', true],
            ['owner.menu-categories.index', 'fa-layer-group', 'Menu Categories', 'owner.menu-categories.*', true],
        ],
        'Restaurant' => [
            ['owner.hours.edit', 'fa-clock', 'Opening Hours', 'owner.hours.*', true],
            ['owner.offers.index', 'fa-tags', 'Offers', 'owner.offers.*', true],
            ['owner.gallery.index', 'fa-images', 'Photo Gallery', 'owner.gallery.*', true],
            ['owner.announcements.index', 'fa-bullhorn', 'Announcements', 'owner.announcements.*', true],
            ['owner.reviews.index', 'fa-star', 'Reviews', 'owner.reviews.*', true],
        ],
        'Tables' => [
            ['owner.tables.index', 'fa-chair', 'Tables & QR', 'owner.tables.*', true],
            ['owner.reservations.index', 'fa-calendar-check', 'Reservations', 'owner.reservations.*', true],
        ],
        'Customers & Money' => [
            ['owner.khata.index', 'fa-book', 'Khata Book', 'owner.khata.*', true],
            ['owner.customers.index', 'fa-users', 'Customers', 'owner.customers.*', true],
            ['owner.earnings.index', 'fa-lock', 'Earnings & Reports', 'owner.earnings.*|owner.finance.*', true],
        ],
        'Settings' => [
            ['owner.theme.edit', 'fa-palette', 'Theme', 'owner.theme.*', true],
            ['owner.activity', 'fa-shield-halved', 'Account Activity', 'owner.activity'],
        ],
    ];
@endphp

@section('body')
<div class="panel-shell">
    <aside class="panel-sidebar" aria-label="Owner navigation">
        <div class="brand"><span class="logo"><i class="fa-solid fa-utensils"></i></span> {{ setting('site_name', 'MyRestaurant') }}</div>
        <div class="px-3 pb-2">
            <div class="d-flex align-items-center gap-2 p-2 rounded-3" style="background:rgba(255,255,255,.05)">
                <div class="avatar">
                    @if ($restaurant?->profile?->logoUrl())<img src="{{ $restaurant->profile->logoUrl() }}" alt="">@else{{ mb_substr($restaurant?->name ?? 'R', 0, 1) }}@endif
                </div>
                <div class="min-w-0">
                    <div class="text-white fw-700 text-truncate small">{{ $restaurant?->name }}</div>
                    <div class="small-xs">
                        @if ($live)<span class="text-success"><span class="status-dot bg-success"></span>Live</span>
                        @else<span class="text-warning"><span class="status-dot bg-warning"></span>{{ $restaurant?->statusLabel() }}</span>@endif
                    </div>
                </div>
            </div>
        </div>
        <div class="nav-scroll">
            @foreach ($nav as $section => $items)
                <div class="nav-section">{{ $section }}</div>
                @foreach ($items as $item)
                    @php $locked = ($item[4] ?? false) && ! $live; @endphp
                    <a class="nav-item {{ request()->routeIs(...explode('|', $item[3])) ? 'active' : '' }} {{ $locked ? 'opacity-50' : '' }}" href="{{ route($item[0]) }}">
                        <i class="fa-solid {{ $item[1] }}"></i> {{ $item[2] }}
                        @if ($locked)<i class="fa-solid fa-lock ms-auto small-xs" style="width:auto"></i>@endif
                        @if ($item[0] === 'owner.orders.index' && $live)<span class="count" data-orders-count @if (! $activeOrders) hidden @endif>{{ $activeOrders }}</span>@endif
                    </a>
                @endforeach
            @endforeach
            @if ($live)
                <div class="nav-section">Public</div>
                <a class="nav-item" href="{{ route('restaurant.show', $restaurant->slug) }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View public page</a>
            @endif
        </div>
        <div class="user-box d-flex align-items-center gap-2">
            <div class="min-w-0 flex-fill">
                <div class="text-white fw-600 text-truncate">{{ $owner->name }}</div>
                <div class="small-xs text-truncate">{{ $owner->email }}</div>
            </div>
            <form method="POST" action="{{ route('owner.logout') }}">@csrf
                <button class="btn btn-icon btn-sm text-white" style="background:rgba(255,255,255,.08)" title="Log out"><i class="fa-solid fa-right-from-bracket"></i></button>
            </form>
        </div>
    </aside>
    <div class="panel-backdrop"></div>

    <div class="panel-main has-bottom-nav">
        <header class="panel-topbar">
            <button class="btn btn-light btn-icon d-lg-none" data-sidebar-toggle aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
            <div class="fw-700 text-truncate">@yield('title', 'Dashboard')</div>
            <div class="ms-auto d-flex gap-2">
                @if ($live)
                    <button type="button" class="btn btn-warning btn-sm fw-700" id="orderSoundUnlock" hidden><i class="fa-solid fa-volume-high"></i> Tap to enable sound</button>
                    <button type="button" class="btn btn-light btn-icon sound-btn" id="orderSoundBtn" title="Order sound"><i class="fa-solid fa-volume-high"></i></button>
                @endif
                <a href="{{ route('owner.notifications') }}" class="btn btn-light btn-icon position-relative" title="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    @if ($unread)<span class="position-absolute top-0 start-100 translate-middle badge bg-danger">{{ $unread }}</span>@endif
                </a>
            </div>
        </header>

        <div class="panel-content">
            @if ($restaurant && ! $live)
                <div class="alert {{ $restaurant->status === 'rejected' || ! $restaurant->is_active ? 'alert-danger' : 'alert-warning' }} d-flex gap-3 align-items-start">
                    <i class="fa-solid fa-circle-info mt-1"></i>
                    <div>
                        @if ($restaurant->status === 'pending')
                            <strong>Your restaurant is pending approval.</strong> You can complete your profile now. Menu, tables, Khata and reports unlock once an admin approves your registration.
                        @elseif ($restaurant->status === 'rejected')
                            <strong>Your registration was not approved.</strong> {{ $restaurant->rejection_reason }}
                        @else
                            <strong>Your restaurant has been deactivated</strong> by the platform administrator and is hidden from customers.
                        @endif
                    </div>
                </div>
            @endif

            @if ($errors->any() && ! View::hasSection('inline_errors'))
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<nav class="bottom-nav" aria-label="Owner quick navigation">
    <a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.dashboard') ? 'active' : '' }}"><i class="fa-solid fa-gauge-high"></i>Home</a>
    <a href="{{ route('owner.orders.index') }}" class="{{ request()->routeIs('owner.orders.*') ? 'active' : '' }}"><i class="fa-solid fa-bell-concierge"></i>Orders<span class="nav-count" data-orders-count @if (! $activeOrders) hidden @endif>{{ $activeOrders }}</span></a>
    <a href="{{ route('owner.daily-menu.index') }}" class="{{ request()->routeIs('owner.daily-menu.*', 'owner.menu.*') ? 'active' : '' }}"><i class="fa-solid fa-bowl-food"></i>Menu</a>
    <a href="{{ route('owner.tables.index') }}" class="{{ request()->routeIs('owner.tables.*') ? 'active' : '' }}"><i class="fa-solid fa-chair"></i>Tables</a>
    <a href="#" data-sidebar-toggle><i class="fa-solid fa-ellipsis"></i>More</a>
</nav>

@if ($live)
    {{-- Live order alert (rings until the order is accepted) --}}
    <div class="order-alert" id="orderAlert" role="alert" hidden>
        <div class="bell"><i class="fa-solid fa-bell"></i></div>
        <div class="min-w-0 flex-fill">
            <div class="fw-800 text-truncate" id="orderAlertText">New order</div>
            <div class="small text-truncate" style="opacity:.9" id="orderAlertSub"></div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-white px-1" id="orderAlertMute" title="Stop ringing for these orders"><i class="fa-solid fa-volume-xmark"></i></button>
        <a href="{{ route('owner.orders.index') }}" class="btn btn-light btn-sm fw-700">View</a>
    </div>
    {{-- After the 15s ring: small reminder at the bottom until the order is accepted --}}
    <a href="{{ route('owner.orders.index') }}" class="order-mini" id="orderAlertMini" hidden>
        <span class="ping"></span><i class="fa-solid fa-bell"></i><span id="orderMiniText">Orders waiting</span><span class="go">View <i class="fa-solid fa-chevron-right"></i></span>
    </a>
@endif
@endsection

@if ($live)
@push('scripts')
<script>window.MR_ORDERS = { pollUrl: @json(route('owner.orders.poll')), ordersUrl: @json(route('owner.orders.index')), icon: @json(asset('icons/icon-192.png')), onOrdersPage: @json(request()->routeIs('owner.orders.*')) };</script>
<script src="{{ asset('js/order-alerts.js') }}?v=3"></script>
@endpush
@endif
