@extends('layouts.admin')
@section('title', 'Login activity')

@section('content')
<x-page-header title="Login activity" subtitle="Owner and admin logins, failures and financial report unlocks." />
<form method="GET" class="card p-2 mb-3"><div class="row g-2">
    <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Email"></div>
    <div class="col-8 col-md-4"><select name="event" class="form-select"><option value="">All events</option>
        @foreach (['login', 'logout', 'failed', 'finance_unlock', 'finance_unlock_failed'] as $e)<option @selected(request('event') === $e)>{{ $e }}</option>@endforeach</select></div>
    <div class="col-4 col-md-2"><button class="btn btn-dark w-100">Filter</button></div>
</div></form>
<div class="card">
    <table class="table table-cards">
        <thead><tr><th>When</th><th>Account</th><th>Event</th><th>Portal</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="td-main" data-label="">{{ $l->created_at->format('d M Y, g:i A') }}</td>
                <td data-label="Account">{{ $l->email }}</td>
                <td data-label="Event"><span class="badge badge-soft-{{ str_contains($l->event, 'failed') ? 'danger' : ($l->event === 'login' ? 'success' : 'secondary') }}">{{ $l->event }}</span></td>
                <td data-label="Portal">{{ $l->guard === 'admin' ? 'Admin' : 'Owner' }}</td>
                <td data-label="IP">{{ $l->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty icon="fa-right-to-bracket" title="No activity" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
