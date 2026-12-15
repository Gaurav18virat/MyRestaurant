@extends('layouts.base')
@section('title', 'Order '.$order->number().' · '.$restaurant->name)
@section('noindex', true)

@php
    $fmt = fn ($p) => money($p, fmod((float) $p, 1) != 0);
    $steps = ['new' => ['Placed', 'fa-receipt'], 'preparing' => ['Preparing', 'fa-fire-burner'], 'served' => ['Served', 'fa-bell-concierge'], 'completed' => ['Paid', 'fa-circle-check']];
    $keys = array_keys($steps);
    $pos = array_search($order->status, $keys, true);
    $headline = [
        'new' => ['Order sent to the kitchen!', 'Waiting for the restaurant to accept it.', 'fa-paper-plane', 'ok'],
        'preparing' => ['Your food is being prepared', 'Sit back and relax, it will be served soon.', 'fa-fire-burner', 'ok'],
        'served' => ['Enjoy your meal!', 'Want something more? Add items below.', 'fa-utensils', 'ok'],
        'completed' => ['Thank you!', 'Your bill is settled. Hope to see you again.', 'fa-heart', 'ok'],
        'cancelled' => ['Order cancelled', $order->cancel_reason ?: 'Please ask the staff for help.', 'fa-ban', 'busy'],
    ][$order->status];
@endphp

@section('body')
<x-rt-theme :restaurant="$restaurant">
<div class="qr-page">
    <div class="qr-card">
        <div class="d-flex align-items-center gap-2 mb-3">
            <a href="{{ route('qr.table', $table->qr_token) }}" class="btn btn-light btn-icon btn-sm" aria-label="Back"><i class="fa-solid fa-arrow-left"></i></a>
            <div class="fw-700 text-truncate">{{ $restaurant->name }}</div>
            <span class="ms-auto badge bg-dark">{{ $order->tableLabel() }}</span>
        </div>

        <div class="card p-4 text-center">
            <div class="big-status {{ $headline[3] }}"><i class="fa-solid {{ $headline[2] }}"></i></div>
            <div class="small text-muted fw-700">ORDER {{ $order->number() }}</div>
            <h1 class="h5 mb-1">{{ $headline[0] }}</h1>
            <p class="text-muted small mb-0">{{ $headline[1] }}</p>

            @if ($order->status !== 'cancelled')
                <div class="order-steps">
                    @foreach ($steps as $k => [$label, $icon])
                        @php $i = array_search($k, $keys, true); @endphp
                        <div class="st {{ $i < $pos || $order->status === 'completed' ? 'done' : ($i === $pos ? 'now' : '') }}">
                            <div class="dot"><i class="fa-solid {{ $i < $pos ? 'fa-check' : $icon }} small"></i></div>{{ $label }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex justify-content-between"><span>Your items</span><span class="text-muted small fw-600"><i class="fa-solid fa-user-group me-1"></i>{{ $order->guestsLabel() }} · {{ $order->itemCount() }} items</span></div>
            <div class="card-body pt-2">
                @foreach ($order->items->groupBy('round') as $round => $items)
                    @if ($order->rounds > 1)<div class="round-sep">{{ $round == 1 ? 'First order' : 'Added later' }} · {{ $items->first()->created_at->timezone($restaurant->timezone)->format('g:i A') }}</div>@endif
                    @foreach ($items as $it)
                        <div class="d-flex gap-2 py-1">
                            <x-veg :veg="$it->is_veg" class="mt-1" />
                            <div class="flex-fill">{{ $it->quantity }} × {{ $it->name }}</div>
                            <div class="fw-700">{{ $fmt($it->line_total) }}</div>
                        </div>
                    @endforeach
                @endforeach
                @if ($order->note)<div class="small text-muted mt-2"><i class="fa-solid fa-note-sticky me-1"></i>{{ $order->note }}</div>@endif
                <div class="d-flex justify-content-between fw-800 fs-5 mt-2 pt-2 border-top"><span>Total</span><span>{{ $fmt($order->total) }}</span></div>
            </div>
        </div>

        @if ($order->isOpen())
            <a href="{{ route('qr.menu', $table->qr_token) }}" class="btn btn-primary btn-lg w-100 mt-3"><i class="fa-solid fa-plus"></i> Add more items</a>
            <p class="text-center small text-muted mt-2 mb-0"><i class="fa-solid fa-rotate me-1"></i>This page updates automatically.</p>
        @else
            <a href="{{ route('qr.menu', $table->qr_token) }}" class="btn btn-light w-100 mt-3"><i class="fa-solid fa-utensils"></i> Start a new order</a>
        @endif
    </div>
</div>
</x-rt-theme>
@endsection

@push('scripts')
@if ($order->isOpen())
<script>
$(function () {
    let sig = null;
    const check = () => $.ajax({ url: @json(route('qr.order.status', $table->qr_token)), global: false, cache: false }).done(r => {
        if (sig === null) { sig = r.sig; return; }
        if (r.sig !== sig) { if (navigator.vibrate) navigator.vibrate([120, 80, 120]); window.location.reload(); }
    });
    check();
    setInterval(check, 8000);
});
</script>
@endif
@endpush
