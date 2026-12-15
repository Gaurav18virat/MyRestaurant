@extends('layouts.admin')
@section('title', 'Customers')

@section('content')
<x-page-header title="Customers" subtitle="Customer identities across the platform (one per mobile number)." />

<form method="GET" class="card p-2 mb-3"><div class="row g-2">
    <div class="col-md-7"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or mobile"></div>
    <div class="col-8 col-md-3"><select name="status" class="form-select"><option value="">All</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
    <div class="col-4 col-md-2"><button class="btn btn-dark w-100">Filter</button></div>
</div></form>

<div class="card">
    <table class="table table-cards">
        <thead><tr><th>Customer</th><th>Mobile</th><th>Khata accounts</th><th>Reviews</th><th>Joined</th><th>Status</th><th class="text-end"></th></tr></thead>
        <tbody>
        @forelse ($customers as $c)
            <tr>
                <td class="td-main" data-label=""><a href="{{ route('admin.customers.show', $c) }}" class="text-reset">{{ $c->name }}</a></td>
                <td data-label="Mobile">{{ $c->mobile }}</td>
                <td data-label="Khata">{{ $c->khata_accounts_count }}</td>
                <td data-label="Reviews">{{ $c->reviews_count }}</td>
                <td data-label="Joined">{{ $c->created_at->format('d M Y') }}</td>
                <td data-label="Status"><x-status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
                <td class="text-end" data-label="">
                    <form method="POST" action="{{ route('admin.customers.toggle', $c) }}" class="d-inline">@csrf @method('PATCH')
                        <button class="btn btn-light btn-sm" data-confirm="{{ $c->is_active ? 'Deactivate' : 'Activate' }} {{ $c->name }}?" data-confirm-style="primary">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                    <a href="{{ route('admin.customers.show', $c) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-eye"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="fa-users" title="No customers found" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
