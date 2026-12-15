@extends('layouts.admin')
@section('title', $customer->name)

@section('content')
<x-page-header :title="$customer->name" :subtitle="$customer->mobile.' · joined '.$customer->created_at->format('d M Y')">
    <a href="{{ route('admin.customers.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i></a>
    <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}">@csrf @method('PATCH')
        <button class="btn btn-light">{{ $customer->is_active ? 'Deactivate' : 'Activate' }}</button></form>
    <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}">@csrf @method('DELETE')
        <button class="btn btn-light text-danger" data-confirm="Delete this customer? Their khata history stays with the restaurants." data-confirm-ok="Delete"><i class="fa-solid fa-trash"></i></button></form>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card"><div class="card-header">Khata memberships</div>
            <ul class="list-clean">
                @forelse ($customer->khataAccounts as $a)
                    <li class="p-3 border-bottom d-flex justify-content-between small"><span class="fw-600">{{ $a->restaurant?->name }}</span><span class="text-muted">{{ ucfirst($a->customer_type) }} · since {{ $a->created_at->format('M Y') }}</span></li>
                @empty
                    <li class="p-3 small text-muted">None</li>
                @endforelse
            </ul>
            <div class="card-body pt-2 form-hint"><i class="fa-solid fa-lock me-1"></i>Balances are private to each restaurant.</div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header">Reviews</div>
            <ul class="list-clean">
                @forelse ($customer->reviews as $r)
                    <li class="p-3 border-bottom small"><strong>{{ $r->restaurant?->name }}</strong> · {{ $r->rating }}★ · {{ $r->title }} <x-status-badge :status="$r->status" /></li>
                @empty
                    <li class="p-3 small text-muted">None</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
