@extends('layouts.public')
@section('title', 'Verify OTP')
@section('noindex', true)

@section('content')
<div class="container py-4" style="max-width:460px">
    <div class="card p-4">
        <h1 class="h4 text-center mb-1">Enter verification code</h1>
        <p class="text-muted small text-center mb-4">Sent to {{ $mobile }} · valid for {{ config('myrestaurant.otp.ttl_minutes') }} minutes</p>

        @if (session('demo_otp'))
            <div class="alert alert-info small text-center"><i class="fa-solid fa-flask me-1"></i>Demo mode (no SMS gateway): your code is <strong class="fs-5 ms-1">{{ session('demo_otp') }}</strong></div>
        @endif

        <form method="POST" action="{{ route('customer.otp.verify') }}">
            @csrf
            <input type="text" name="code" class="form-control form-control-lg text-center fw-800 @error('code') is-invalid @enderror" style="letter-spacing:.6em;font-size:1.6rem" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
            @error('code')<div class="invalid-feedback text-center">{{ $message }}</div>@enderror
            <button class="btn btn-primary btn-lg w-100 mt-3">Verify & continue</button>
        </form>
        <div class="text-center mt-3 small"><a href="{{ route('customer.login') }}">Use a different number / resend</a></div>
    </div>
</div>
@endsection
