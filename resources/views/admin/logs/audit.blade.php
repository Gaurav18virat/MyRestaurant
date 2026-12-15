@extends('layouts.admin')
@section('title', 'Audit logs')

@section('content')
<x-page-header title="Audit logs" subtitle="Append-only record of sensitive actions." />
<form method="GET" class="mb-3" style="max-width:360px">
    <select name="action" class="form-select" onchange="this.form.submit()">
        <option value="">All actions</option>
        @foreach (['restaurant' => 'Restaurant', 'admin' => 'Admin actions', 'khata' => 'Khata', 'earnings' => 'Earnings', 'table' => 'Tables', 'account' => 'Accounts'] as $k => $v)
            <option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>
        @endforeach
    </select>
</form>
<div class="card">
    <table class="table table-cards">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Restaurant</th><th>IP</th><th>Details</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="td-main" data-label="">{{ $l->created_at->format('d M Y, g:i A') }}</td>
                <td data-label="User">{{ $l->user?->name ?? 'System / guest' }}</td>
                <td data-label="Action"><code>{{ $l->action }}</code></td>
                <td data-label="Restaurant">{{ $l->restaurant?->name ?? '—' }}</td>
                <td data-label="IP">{{ $l->ip_address }}</td>
                <td data-label="Details" class="small text-muted" style="max-width:300px">
                    {{-- Financial amounts are never shown to platform admins --}}
                    @if (! str_starts_with($l->action, 'khata') && ! str_starts_with($l->action, 'earnings'))
                        {{ \Illuminate\Support\Str::limit(json_encode($l->new_values), 120) }}
                    @else <i class="fa-solid fa-lock"></i> private @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="fa-clipboard-list" title="No log entries" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
