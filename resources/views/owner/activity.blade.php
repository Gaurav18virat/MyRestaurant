@extends('layouts.owner')
@section('title', 'Account activity')

@section('content')
<x-page-header title="Account activity" subtitle="Logins, logouts and access to financial reports on your account." />
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-cards">
                <thead><tr><th>Event</th><th>When</th><th>IP address</th><th>Device</th></tr></thead>
                <tbody>
                    @forelse ($logins as $l)
                        @php
                            $labels = ['login' => ['Logged in', 'success'], 'logout' => ['Logged out', 'secondary'], 'failed' => ['Failed login', 'danger'],
                                'finance_unlock' => ['Opened earnings', 'info'], 'finance_unlock_failed' => ['Earnings: wrong password', 'danger']];
                            [$lbl, $cls] = $labels[$l->event] ?? [$l->event, 'secondary'];
                        @endphp
                        <tr>
                            <td class="td-main" data-label=""><span class="badge badge-soft-{{ $cls }}">{{ $lbl }}</span></td>
                            <td data-label="When">{{ $l->created_at->format('d M Y, g:i A') }}</td>
                            <td data-label="IP">{{ $l->ip_address }}</td>
                            <td data-label="Device" class="small text-muted text-truncate" style="max-width:260px">{{ \Illuminate\Support\Str::limit($l->user_agent, 60) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="fa-shield-halved" title="No activity yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logins->links() }}</div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Change password</div>
            <form class="card-body" method="POST" action="{{ route('owner.account.password') }}">
                @csrf @method('PUT')
                <x-input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
                <x-input name="password" type="password" label="New password" required autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
                <button class="btn btn-primary w-100">Update password</button>
            </form>
        </div>
    </div>
</div>
@endsection
