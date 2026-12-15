@extends('layouts.owner')
@section('title', 'Confirm password')

@section('content')
<div class="row justify-content-center py-lg-5">
    <div class="col-md-7 col-lg-5">
        <div class="card p-4">
            <div class="empty-state p-0 mb-2"><div class="icon" style="background:#15171c;color:#fff"><i class="fa-solid fa-lock"></i></div></div>
            <h1 class="h4 text-center mb-1">Earnings & Reports</h1>
            <p class="text-muted small text-center mb-4">This is a private financial area. Please confirm your password to continue. Access stays unlocked for {{ config('myrestaurant.finance_confirm_minutes') }} minutes and every unlock is logged.</p>
            <form method="POST" action="{{ route('owner.finance.confirm') }}">
                @csrf
                <x-input name="password" type="password" label="Your password" required autofocus autocomplete="current-password" />
                <button class="btn btn-dark btn-lg w-100"><i class="fa-solid fa-unlock"></i> Unlock reports</button>
            </form>
        </div>
    </div>
</div>
@endsection
