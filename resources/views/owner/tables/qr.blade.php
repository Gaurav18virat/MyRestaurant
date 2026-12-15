@extends('layouts.owner')
@section('title', 'QR · '.$table->label())

@section('content')
<x-page-header :title="$table->label()" subtitle="Unique QR code for this table">
    <a href="{{ route('owner.tables.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Tables</a>
</x-page-header>

<div class="row g-3 justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card p-4 text-center">
            <img src="{{ $qr }}" alt="QR code for {{ $table->label() }}" class="mx-auto" style="width:100%;max-width:320px">
            <div class="fw-800 fs-4 mt-2">Table {{ $table->table_number }}</div>
            <div class="small text-muted">{{ $table->capacity }} persons · generated {{ $table->qr_generated_at?->format('d M Y, g:i A') }}</div>
            <div class="d-grid gap-2 mt-4">
                <a href="{{ route('owner.tables.qr.png', [$table, 'download' => 1]) }}" class="btn btn-primary"><i class="fa-solid fa-download"></i> Download PNG</a>
                <a href="{{ route('owner.tables.print', $table) }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-print"></i> Print</a>
                <button class="btn btn-light" data-copy="{{ $table->qrUrl() }}"><i class="fa-regular fa-copy"></i> Copy link</button>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-5">
        <div class="card p-4">
            <h2 class="h6 fw-800"><i class="fa-solid fa-shield-halved text-primary me-2"></i>Security</h2>
            <p class="small text-muted">The QR contains a long random token, not your table number — it can't be guessed. If a printed QR is misused or lost, regenerate it: the old code stops working immediately.</p>
            <form method="POST" action="{{ route('owner.tables.regenerate', $table) }}">
                @csrf
                <button class="btn btn-outline-danger w-100" data-confirm="Old printed QR codes for this table will stop working. Continue?" data-confirm-ok="Regenerate"><i class="fa-solid fa-rotate"></i> Regenerate QR</button>
            </form>
        </div>
    </div>
</div>
@endsection
