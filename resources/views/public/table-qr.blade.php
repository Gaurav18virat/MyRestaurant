@extends('layouts.base')
@section('title', $restaurant->name.' · Table '.$table->table_number)
@section('noindex', true)

@php
    $profile = $restaurant->profile;
    $available = $table->status === 'available';
    $myRes = $mine ? $table->activeReservation : null;
@endphp

@section('body')
<x-rt-theme :restaurant="$restaurant">
<div class="qr-page qx">
    {{-- Header: cover photo + logo --}}
    <header class="qx-hero">
        @if ($profile->coverUrl())<img src="{{ $profile->coverUrl() }}" alt="" class="qx-cover">@endif
        <div class="qx-hero-in">
            <div class="qx-logo">
                @if ($profile->logoUrl())<img src="{{ $profile->logoUrl() }}" alt="{{ $restaurant->name }} logo">@else<span>{{ mb_substr($restaurant->name, 0, 1) }}</span>@endif
            </div>
            <div class="min-w-0">
                <div class="qx-welcome">Welcome to</div>
                <h1 class="qx-name">{{ $restaurant->name }}</h1>
                <div class="qx-city"><i class="fa-solid fa-location-dot"></i> {{ $restaurant->city }}</div>
            </div>
        </div>
    </header>

    <div class="qr-card qx-body">
        {{-- Table ticket --}}
        <div class="qx-ticket" id="statusCard">
            <div class="qx-ticket-top">
                <div class="table-badge qx-badge"><small>Table</small><strong>{{ $table->table_number }}</strong></div>
                <div class="text-start min-w-0">
                    <div class="qx-you">You're sitting at</div>
                    <div class="qx-tname">{{ $table->name ?: 'Table '.$table->table_number }}</div>
                    <div class="qx-tags">
                        <span><i class="fa-solid {{ \App\Models\RestaurantTable::SEATING[$table->seating]['icon'] ?? 'fa-user-group' }}"></i>{{ $table->seatingLabel() }}</span>
                        <span><i class="fa-solid fa-user-group"></i>Seats {{ $table->capacity }}</span>
                    </div>
                </div>
            </div>
            <div class="qx-cut" aria-hidden="true"></div>
            <div class="qx-ticket-bottom text-center">

            @if ($table->isShared())
                <span class="badge {{ $seatsFree ? 'badge-soft-success' : 'badge-soft-danger' }} mb-2"><i class="fa-solid fa-chair me-1"></i>{{ $seatsFree }} of {{ $table->capacity }} seats free</span>
                @php $mySeats = $openOrder?->seatList() ?? []; @endphp
                @include('public.partials.seat-map', ['table' => $table, 'taken' => array_values(array_diff($table->takenSeatNumbers(), $mySeats)), 'mine' => $mySeats, 'pick' => false])
                <p class="small text-muted mb-0 mt-2">Public table: each person orders and pays separately for their own seat.@if ($openOrder && $openOrder->seatLabel()) You are on <strong>{{ $openOrder->seatLabel() }}</strong>.@endif</p>
            @else
            <div id="stateAvailable" @unless($available && ! $myRes) hidden @endunless>
                <div class="qx-avail"><span class="pulse"></span>Table is free</div>
                <button class="btn qx-reserve {{ $ordering['ok'] ? '' : 'solid' }} w-100" data-bs-toggle="modal" data-bs-target="#nameModal"><i class="fa-solid fa-chair"></i> Reserve this table</button>
            </div>

            <div id="stateMine" @unless($myRes) hidden @endunless>
                <div class="big-status ok"><i class="fa-solid fa-check"></i></div>
                <h2 class="h5 mb-1">Table reserved!</h2>
                <p class="text-muted small mb-0" id="mineText">
                    @if ($myRes)
                        {{ $myRes->customer_name ? 'Reserved for '.$myRes->customer_name.' · ' : '' }}Table {{ $table->table_number }} · {{ $myRes->reserved_at->format('g:i A') }}
                    @endif
                </p>
            </div>

            <div id="stateBusy" @if($available || $myRes) hidden @endif>
                <div class="big-status busy"><i class="fa-solid fa-hourglass-half"></i></div>
                <h2 class="h5 mb-1">This table is already reserved.</h2>
                <p class="text-muted small mb-0">Please ask the staff for another table.</p>
            </div>
            @endif
            </div>
        </div>

        {{-- Running order --}}
        @if ($openOrder)
            <a href="{{ route('qr.order', $table->qr_token) }}" class="qx-order">
                <span class="ic"><i class="fa-solid fa-receipt"></i></span>
                <span class="flex-fill min-w-0">
                    <span class="d-block fw-800">Your order {{ $openOrder->number() }}</span>
                    <span class="d-block small opacity-75">{{ $openOrder->statusLabel() }} · {{ money($openOrder->total) }}</span>
                </span>
                <span class="qx-track">Track <i class="fa-solid fa-chevron-right"></i></span>
            </a>
        @endif

        {{-- Main action --}}
        @if ($ordering['ok'])
            @if ($table->isShared() && ! $openOrder && $seatsFree === 0)
                <div class="qx-note warn"><i class="fa-solid fa-users"></i><span>All {{ $table->capacity }} seats at this public table are taken. Please ask the staff for another seat.</span></div>
            @else
                <a href="{{ route('qr.menu', $table->qr_token) }}" class="qx-cta">
                    <span class="ic"><i class="fa-solid fa-utensils"></i></span>
                    <span class="flex-fill text-start">
                        <span class="d-block t1">{{ $openOrder ? 'Add more items' : 'Order food from this table' }}</span>
                        <span class="d-block t2">Browse the menu &amp; order from your phone</span>
                    </span>
                    <i class="fa-solid fa-arrow-right arrow"></i>
                </a>
            @endif
        @else
            <div class="qx-note"><i class="fa-solid fa-circle-info"></i><span>{{ $ordering['reason'] }}</span></div>
        @endif

        {{-- Quick actions --}}
        <div class="qx-grid">
            <a href="{{ route('restaurant.show', $restaurant->slug) }}#today" class="qx-tile"><span class="ic"><i class="fa-solid fa-bowl-food"></i></span>Today's menu</a>
            <button type="button" class="qx-tile" data-bs-toggle="modal" data-bs-target="#khataModal"><span class="ic"><i class="fa-solid fa-book"></i></span>Add to Khata</button>
            @if ($profile->phone)
                <a href="tel:{{ $profile->phone }}" class="qx-tile"><span class="ic"><i class="fa-solid fa-phone"></i></span>Call us</a>
            @endif
            <a href="{{ route('restaurant.show', $restaurant->slug) }}#reviews" class="qx-tile"><span class="ic"><i class="fa-solid fa-star"></i></span>Reviews</a>
        </div>

        {{-- How it works --}}
        @if ($ordering['ok'] && ! $openOrder)
            <div class="qx-steps">
                <div class="qx-steps-title">How it works</div>
                <div class="qx-step"><span>1</span><div><strong>Pick your dishes</strong><small>Browse today's specials and the full menu</small></div></div>
                <div class="qx-step"><span>2</span><div><strong>Place the order</strong><small>It goes straight to the kitchen</small></div></div>
                <div class="qx-step"><span>3</span><div><strong>Enjoy your meal</strong><small>Food is served right at Table {{ $table->table_number }}</small></div></div>
            </div>
        @endif

        <p class="text-center small text-muted mt-4 mb-0">Powered by <a href="{{ route('home') }}" class="fw-700 rt-primary text-decoration-none">{{ setting('site_name', 'MyRestaurant') }}</a></p>
    </div>
</div>

{{-- Optional name popup --}}
<div class="modal fade" id="nameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" id="reserveForm" action="{{ route('qr.reserve', $table->qr_token) }}">
            <div class="modal-header"><h5 class="modal-title">Reserve Table {{ $table->table_number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <label class="form-label" for="custName">Your name <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" class="form-control form-control-lg" id="custName" name="customer_name" maxlength="100" placeholder="e.g. Rahul" autocomplete="given-name">
                <div class="form-hint">Leave blank to reserve with just the table number.</div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-lg w-100">Confirm reservation</button></div>
        </form>
    </div>
</div>

{{-- Khata registration popup --}}
<div class="modal fade" id="khataModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" id="khataForm" action="{{ route('qr.khata', $table->qr_token) }}">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-book text-primary me-2"></i>Khata Book</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Pay monthly or partially? Join {{ $restaurant->name }}'s Khata Book so your purchases can be added to your account.</p>
                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required minlength="2" maxlength="120" autocomplete="name"></div>
                <div class="mb-1"><label class="form-label">Mobile number</label><input type="tel" name="mobile" class="form-control" required inputmode="numeric" maxlength="13" placeholder="10-digit mobile" autocomplete="tel"></div>
                <div class="form-hint">Already registered? We'll find your existing account by mobile number.</div>
                <div id="khataDone" class="alert alert-success small mt-3 mb-0" hidden></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Join Khata Book</button></div>
        </form>
    </div>
</div>
</x-rt-theme>
@endsection

@push('scripts')
<script>
$(function () {
    @if ($available && ! $myRes && ! $ordering['ok'] && ! $table->isShared())
        setTimeout(() => bootstrap.Modal.getOrCreateInstance(document.getElementById('nameModal')).show(), 350);
    @endif

    $('#reserveForm').on('submit', function (e) {
        e.preventDefault();
        const $b = $(this).find('[type=submit]').addClass('is-loading').prop('disabled', true);
        $.post(this.getAttribute('action'), $(this).serialize())
            .done(function (r) {
                bootstrap.Modal.getInstance(document.getElementById('nameModal')).hide();
                $('#stateAvailable').attr('hidden', true);
                $('#mineText').text((r.customer_name ? 'Reserved for ' + r.customer_name + ' · ' : '') + r.table + ' · ' + r.reserved_at);
                $('#stateMine').removeAttr('hidden');
                toast(r.message);
            })
            .fail(function (xhr) {
                bootstrap.Modal.getInstance(document.getElementById('nameModal')).hide();
                if (xhr.status === 409) {
                    $('#stateAvailable').attr('hidden', true);
                    $('#stateBusy').removeAttr('hidden');
                    toast(xhr.responseJSON.message, 'error');
                } else { ajaxError(xhr); }
            })
            .always(() => $b.removeClass('is-loading').prop('disabled', false));
    });

    $('#khataForm').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this), $b = $f.find('[type=submit]').addClass('is-loading').prop('disabled', true);
        $.post(this.getAttribute('action'), $f.serialize())
            .done(function (r) {
                $('#khataDone').html('').append($('<span>').text(r.message)).append(' <a class="fw-700" href="' + r.login_url + '">View my Khata</a>').removeAttr('hidden');
                $f.find('input').prop('disabled', true);
                $b.attr('hidden', true);
            })
            .fail(ajaxError)
            .always(() => $b.removeClass('is-loading').prop('disabled', false));
    });
});
</script>
@endpush
