@extends('layouts.owner')
@section('title', 'Khata Book')

@section('content')
<x-page-header title="Khata Book" subtitle="Credit accounts for regular customers who pay monthly or partially.">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newKhata"><i class="fa-solid fa-user-plus"></i> Add customer</button>
</x-page-header>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-users" label="Khata customers" :value="$totals['customers']" color="blue" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-scale-unbalanced" label="Total outstanding" :value="money($totals['outstanding'], false)" color="red" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-receipt" label="Credit given this month" :value="money($totals['month_purchases'], false)" color="orange" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="fa-hand-holding-dollar" label="Collected this month" :value="money($totals['month_paid'], false)" color="green" /></div>
</div>

<div class="seg mb-3">
    @foreach ($sections as $k => $label)
        <a href="{{ route('owner.khata.index', ['section' => $k] + request()->only('q')) }}" class="{{ $section === $k ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" class="mb-3">
    <input type="hidden" name="section" value="{{ $section }}">
    <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name or mobile"></div>
</form>

<div class="card">
    <table class="table table-cards">
        <thead><tr><th>Customer</th><th>Type</th><th class="text-end">Purchases</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th></th></tr></thead>
        <tbody>
        @forelse ($accounts as $a)
            <tr>
                <td class="td-main" data-label="">
                    <a href="{{ route('owner.khata.show', $a) }}" class="d-flex align-items-center gap-2 text-reset">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($a->customer->name, 0, 1)) }}</span>
                        <span><span class="d-block fw-700">{{ $a->customer->name }}</span><span class="small text-muted fw-normal">{{ $a->customer->mobile }}</span></span>
                    </a>
                </td>
                <td data-label="Type"><span class="badge badge-soft-{{ $a->customer_type === 'monthly' ? 'info' : 'secondary' }}">{{ ucfirst($a->customer_type) }}</span></td>
                <td data-label="Purchases" class="text-end">{{ money($a->total_purchases) }}</td>
                <td data-label="Paid" class="text-end money-pos">{{ money($a->total_paid) }}</td>
                <td data-label="Balance" class="text-end {{ $a->balance > 0 ? 'money-neg' : 'money-pos' }}">{{ $a->balance > 0 ? money($a->balance) : 'Paid' }}</td>
                <td class="text-end" data-label=""><a href="{{ route('owner.khata.show', $a) }}" class="btn btn-soft btn-sm">Open <i class="fa-solid fa-chevron-right"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="fa-book" title="No customers in this section" text="Customers can join by scanning a table QR and choosing “Add to Khata”, or you can add them here." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $accounts->links() }}</div>

<div class="modal fade" id="newKhata" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" method="POST" action="{{ route('owner.khata.store') }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Khata customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <x-input name="name" label="Customer name" required maxlength="120" />
                <x-input name="mobile" type="tel" label="Mobile number" required inputmode="numeric" maxlength="13" hint="If this number already exists, the existing customer is linked — no duplicates." />
                <label class="form-label">Customer type</label>
                <div class="seg"><input type="radio" class="btn-check" name="customer_type" id="ctR" value="regular" checked><label class="btn btn-light btn-sm flex-fill" for="ctR">Regular</label>
                    <input type="radio" class="btn-check" name="customer_type" id="ctM" value="monthly"><label class="btn btn-light btn-sm flex-fill" for="ctM">Monthly</label></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary w-100">Open account</button></div>
        </form>
    </div>
</div>
@endsection

@if ($errors->has('mobile') || $errors->has('name'))
@push('scripts')<script>bootstrap.Modal.getOrCreateInstance(document.getElementById('newKhata')).show();</script>@endpush
@endif
