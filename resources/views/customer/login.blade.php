@extends('layouts.public')
@section('title', 'My Khata login')
@section('noindex', true)

@section('content')
<div class="container py-4" style="max-width:460px">
    <div class="card p-4">
        <div class="empty-state p-0 mb-3"><div class="icon"><i class="fa-solid fa-book"></i></div></div>
        <h1 class="h4 text-center mb-1">My Khata</h1>
        <p class="text-muted small text-center mb-4">Enter the mobile number registered with your restaurant. We'll send a one-time code to verify it's you.</p>
        <form method="POST" action="{{ route('customer.otp.send') }}">
            @csrf
            <x-input name="mobile" type="tel" label="Mobile number" prefix="+91" required inputmode="numeric" maxlength="13" placeholder="98765 43210" autocomplete="tel" autofocus />
            <button class="btn btn-primary btn-lg w-100">Send OTP</button>
        </form>
        <p class="small text-muted text-center mt-3 mb-0"><i class="fa-solid fa-lock me-1"></i>You can only ever see your own account.</p>
    </div>
</div>
@endsection
