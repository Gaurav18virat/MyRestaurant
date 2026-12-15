@extends('layouts.auth')
@section('title', 'Admin login')
@section('art_badge', 'Platform Administration')
@section('art_title', 'MyRestaurant control centre.')
@section('art_text', 'Approve restaurants, moderate reviews and keep the platform healthy.')

@section('content')
    <span class="badge badge-soft-primary mb-3"><i class="fa-solid fa-user-shield me-1"></i> Super Admin Portal</span>
    <h1 class="h3 mb-1">Admin sign in</h1>
    <p class="text-muted mb-4">Authorised staff only. All activity is logged.</p>

    <form method="POST" action="{{ route('admin.login') }}" novalidate>
        @csrf
        <x-input name="email" type="email" label="Email" autocomplete="username" required autofocus />
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="small fw-600">Forgot?</a>
            </div>
            <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Remember this device</label>
        </div>
        <button class="btn btn-dark btn-lg w-100">Sign in</button>
    </form>
@endsection
