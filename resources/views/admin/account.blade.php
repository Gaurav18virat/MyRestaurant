@extends('layouts.admin')
@section('title', 'My account')

@section('content')
<x-page-header title="My account" :subtitle="auth('admin')->user()->email" />
<div class="row"><div class="col-lg-5">
    <form class="card" method="POST" action="{{ route('admin.account.password') }}">
        @csrf @method('PUT')
        <div class="card-header">Change password</div>
        <div class="card-body">
            <x-input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
            <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
            <button class="btn btn-primary w-100">Update password</button>
        </div>
    </form>
</div></div>
@endsection
