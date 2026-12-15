@extends('layouts.base')

@section('noindex', true)

@section('body')
    <div class="auth-wrap @yield('auth_class')">
        <aside class="auth-art">
            <a href="{{ route('home') }}" class="mr-brand text-white"><span class="logo"><i class="fa-solid fa-utensils"></i></span>{{ setting('site_name', 'MyRestaurant') }}</a>
            <div>
                <span class="badge bg-white text-dark mb-3">@yield('art_badge', 'Restaurant Partner')</span>
                <h2 class="fw-800">@yield('art_title', 'Run your whole restaurant from your phone.')</h2>
                <p class="opacity-75 mt-3 mb-4">@yield('art_text', "Daily menus, QR table reservations, Khata Book and private earnings reports — all in one place.")</p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="glass-pill"><i class="fa-solid fa-bowl-food text-primary me-1"></i> Today's menu</span>
                    <span class="glass-pill"><i class="fa-solid fa-qrcode text-primary me-1"></i> QR tables</span>
                    <span class="glass-pill"><i class="fa-solid fa-book text-primary me-1"></i> Khata Book</span>
                    <span class="glass-pill"><i class="fa-solid fa-lock text-primary me-1"></i> Private reports</span>
                </div>
            </div>
            <small class="opacity-50">© {{ date('Y') }} {{ setting('site_name', 'MyRestaurant') }}</small>
        </aside>
        <section class="auth-form">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="mr-brand d-lg-none mb-4"><span class="logo"><i class="fa-solid fa-utensils"></i></span>{{ setting('site_name', 'MyRestaurant') }}</a>
                @yield('content')
            </div>
        </section>
    </div>
@endsection
