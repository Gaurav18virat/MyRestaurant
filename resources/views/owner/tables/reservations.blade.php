@extends('layouts.owner')
@section('title', 'Reservations')

@section('content')
<x-page-header title="Reservations" subtitle="History of QR and manual table reservations.">
    <a href="{{ route('owner.tables.index') }}" class="btn btn-light"><i class="fa-solid fa-chair"></i> Tables</a>
</x-page-header>

<form method="GET" class="card p-2 mb-3">
    <div class="row g-2">
        <div class="col-6 col-md-4"><input type="date" name="date" value="{{ request('date') }}" class="form-control" onchange="this.form.submit()"></div>
        <div class="col-6 col-md-4">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (['reserved', 'occupied', 'released'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
        </div>
    </div>
</form>

<div class="card">
    <table class="table table-cards">
        <thead><tr><th>Table</th><th>Customer</th><th>Source</th><th>Reserved at</th><th>Released</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($reservations as $r)
                <tr>
                    <td class="td-main" data-label="">Table {{ $r->table?->table_number }}</td>
                    <td data-label="Customer">{{ $r->customer_name ?: '—' }}</td>
                    <td data-label="Source">@if ($r->source === 'qr')<span class="badge badge-soft-primary"><i class="fa-solid fa-qrcode me-1"></i>QR</span>@else<span class="badge badge-soft-secondary">Manual</span>@endif</td>
                    <td data-label="Reserved">{{ $r->reserved_at->format('d M, g:i A') }}</td>
                    <td data-label="Released">{{ $r->released_at?->format('d M, g:i A') ?? '—' }}</td>
                    <td data-label="Status"><x-status-badge :status="$r->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="fa-calendar-check" title="No reservations found" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $reservations->links() }}</div>
@endsection
