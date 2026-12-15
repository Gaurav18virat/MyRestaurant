@extends('layouts.auth')
@section('title', 'Reset password')

@section('content')
    <h1 class="h3 mb-1">Choose a new password</h1>
    <p class="text-muted mb-4">Use at least 8 characters with letters and numbers.</p>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" type="email" label="Email" :value="$email" required />
        <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <button class="btn btn-primary btn-lg w-100">Reset password</button>
    </form>
@endsection
