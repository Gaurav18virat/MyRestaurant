@extends('layouts.owner')
@section('title', 'Customers')

@section('content')
<x-page-header title="Customers" subtitle="Your Khata customers and guests who reserved tables via QR. Visible only to you." />

<div class="row g-3">
    <div class="col-lg-8">
        <form method="GET" class="mb-3"><div class="input-group"><span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or mobile"></div></form>
        <div class="card">
            <div class="card-header">Khata customers</div>
            <table class="table table-cards">
                <thead><tr><th>Name</th><th>Mobile</th><th>Type</th><th class="text-end">Balance</th><th>Since</th></tr></thead>
                <tbody>
                @forelse ($accounts as $a)
                    <tr>
                        <td class="td-main" data-label=""><a href="{{ route('owner.khata.show', $a) }}" class="text-reset">{{ $a->customer->name }}</a></td>
                        <td data-label="Mobile"><a href="tel:{{ $a->customer->mobile }}">{{ $a->customer->mobile }}</a></td>
                        <td data-label="Type">{{ ucfirst($a->customer_type) }}</td>
                        <td data-label="Balance" class="text-end {{ $a->balance > 0 ? 'money-neg' : 'money-pos' }}">{{ money($a->balance) }}</td>
                        <td data-label="Since">{{ $a->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty icon="fa-users" title="No customers yet" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $accounts->links() }}</div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Recent QR guests</div>
            <ul class="list-clean">
                @forelse ($guests as $g)
                    <li class="d-flex justify-content-between p-3 border-bottom small">
                        <span class="fw-600">{{ $g->customer_name }}</span>
                        <span class="text-muted">{{ $g->visits }} {{ \Illuminate\Support\Str::plural('visit', $g->visits) }} · {{ \Illuminate\Support\Carbon::parse($g->last_visit)->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="p-3 small text-muted">No named QR reservations yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
