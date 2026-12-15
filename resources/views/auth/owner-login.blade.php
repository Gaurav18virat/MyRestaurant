@extends('layouts.auth')
@section('title', 'Restaurant login')

@section('content')
    <h1 class="h3 mb-1">Welcome back 👋</h1>
    <p class="text-muted mb-4">Log in to manage your restaurant.</p>

    <form method="POST" action="{{ route('owner.login') }}" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email" autocomplete="email" required autofocus />
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="small fw-600">Forgot password?</a>
            </div>
            <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Keep me logged in</label>
        </div>
        <button class="btn btn-primary btn-lg w-100">Log in</button>
    </form>

    <div class="divider-text my-4">New to {{ setting('site_name', 'MyRestaurant') }}?</div>
    <a href="{{ route('owner.register') }}" class="btn btn-light w-100"><i class="fa-solid fa-store"></i> Register your restaurant</a>
@endsection
