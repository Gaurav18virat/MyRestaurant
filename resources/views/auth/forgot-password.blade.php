@extends('layouts.auth')
@section('title', 'Forgot password')

@section('content')
    <div class="empty-state p-0 text-start">
        <div class="icon mx-0"><i class="fa-solid fa-key"></i></div>
    </div>
    <h1 class="h3 mb-1">Forgot your password?</h1>
    <p class="text-muted mb-4">Enter your account email and we'll send you a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-input name="email" type="email" label="Email" required autofocus />
        <button class="btn btn-primary btn-lg w-100">Send reset link</button>
    </form>
    <p class="text-center small mt-4"><a href="{{ route('owner.login') }}" class="fw-600"><i class="fa-solid fa-arrow-left me-1"></i>Back to login</a></p>
@endsection
