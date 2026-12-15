@extends('layouts.base')
@section('title', 'Order · '.$restaurant->name.' · Table '.$table->table_number)
@section('noindex', true)

@php
    use App\Services\OrderService;
    $profile = $restaurant->profile;
    $canOrder = $availability['ok'];
    // Ask "how many persons?" only when this phone is about to start a brand-new order.
    $askGuests = $canOrder && ! $openOrder && ! $groupOrder;
    $maxGuests = max(1, $table->maxGuests());
    $fmt = fn ($p) => money($p, fmod((float) $p, 1) != 0);
    $sections = [];
    foreach ($menu['daily'] as $meal => $items) {
        $sections[] = ['id' => 'today-'.$meal, 'title' => "Today's ".(\App\Models\DailyMenuItem::MEAL_TYPES[$meal]['label'] ?? ucfirst($meal)), 'icon' => \App\Models\DailyMenuItem::MEAL_TYPES[$meal]['icon'] ?? 'fa-star', 'type' => 'daily', 'items' => $items];
    }
    foreach ($menu['regular'] as $cat => $items) {
        $sections[] = ['id' => 'cat-'.\Illuminate\Support\Str::slug($cat), 'title' => $cat, 'icon' => 'fa-book-open', 'type' => 'menu', 'items' => $items];
    }
@endphp

@section('body')
<x-rt-theme :restaurant="$restaurant">
<div class="order-page">
    <header class="order-head">
        <div class="inner">
            <a href="{{ route('qr.table', $table->qr_token) }}" class="btn btn-light btn-icon btn-sm" aria-label="Back"><i class="fa-solid fa-arrow-left"></i></a>
            @if ($profile->logoUrl())<img src="{{ $profile->logoUrl() }}" alt="" class="logo">@else<span class="logo">{{ mb_substr($restaurant->name, 0, 1) }}</span>@endif
            <div class="min-w-0">
                <div class="fw-700 text-truncate">{{ $restaurant->name }}</div>
                <div class="small-xs text-muted">Order from your table</div>
            </div>
            <span class="table-pill"><i class="fa-solid fa-chair me-1"></i>Table {{ $table->table_number }}@if ($openOrder && $openOrder->seatLabel()) · {{ $openOrder->seatLabel() }}@endif</span>
            @if ($askGuests)
                <button type="button" class="guest-chip" id="guestChip" data-bs-toggle="modal" data-bs-target="#guestModal" title="{{ $table->isShared() ? 'Your seat' : 'Number of persons' }}"><i class="fa-solid {{ $table->isShared() ? 'fa-chair' : 'fa-user-group' }}"></i> <span>–</span></button>
            @elseif ($openOrder)
                <span class="guest-chip"><i class="fa-solid fa-user-group"></i> {{ $openOrder->guests }}</span>
            @endif
        </div>
    </header>

    <div class="order-wrap">
        @php
            $hr = (int) now()->format('G');
            $greet = $hr < 12 ? 'Good morning' : ($hr < 17 ? 'Good afternoon' : 'Good evening');
            $dishTotal = collect($sections)->sum(fn ($s) => count($s['items']));
        @endphp
        <section class="om-hero">
            @if ($profile->coverUrl())<img src="{{ $profile->coverUrl() }}" alt="" class="om-hero-bg">@endif
            <div class="om-hero-in">
                <div class="om-greet">{{ $greet }} <span class="om-wave">👋</span></div>
                <h1 class="om-h1">What would you like to eat today?</h1>
                <div class="om-chips">
                    <span><i class="fa-solid fa-chair"></i> Table {{ $table->table_number }}</span>
                    <span><i class="fa-solid fa-utensils"></i> {{ $dishTotal }} dishes</span>
                    <span><i class="fa-solid fa-wallet"></i> Pay after meal</span>
                </div>
            </div>
            <i class="fa-solid fa-bowl-food om-float f1" aria-hidden="true"></i>
            <i class="fa-solid fa-pepper-hot om-float f2" aria-hidden="true"></i>
            <i class="fa-solid fa-mug-hot om-float f3" aria-hidden="true"></i>
        </section>

        @if (! $canOrder)
            <div class="alert alert-warning d-flex gap-2 mt-3 mb-0"><i class="fa-solid fa-circle-info mt-1"></i><div>{{ $availability['reason'] }}</div></div>
        @elseif ($openOrder)
            <a href="{{ route('qr.order', $table->qr_token) }}" class="alert alert-success d-flex gap-2 align-items-center mt-3 mb-0 text-decoration-none">
                <i class="fa-solid fa-receipt"></i>
                <div class="small flex-fill"><strong>Your order {{ $openOrder->number() }}@if ($openOrder->seatLabel()) ({{ $openOrder->seatLabel() }})@endif is {{ strtolower($openOrder->statusLabel()) }}.</strong> Items you add now go to the same order.</div>
                <span class="fw-700 small text-nowrap">View <i class="fa-solid fa-chevron-right"></i></span>
            </a>
        @elseif ($groupOrder)
            <div class="alert alert-info d-flex gap-2 mt-3 mb-0 small"><i class="fa-solid fa-people-roof mt-1"></i>
                <div><strong>Family table · order {{ $groupOrder->number() }} is already running.</strong> Items you add go to the same table order and one bill.</div></div>
        @elseif ($table->isShared())
            <div class="alert alert-light border d-flex gap-2 mt-3 mb-0 small"><i class="fa-solid fa-users mt-1 text-primary"></i>
                <div><strong>Public table · {{ $table->seatsFree() }} of {{ $table->capacity }} seats free.</strong> Your order and bill are only for your seat(s).</div></div>
        @endif

        @if (empty($sections))
            <div class="card mt-3"><x-empty icon="fa-bowl-food" title="Menu not available" text="This restaurant hasn't added items yet. Please ask the staff." /></div>
        @else
            <div class="menu-sticky">
                <div class="menu-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="menuSearch" placeholder="Search dishes, e.g. paneer, roti…" autocomplete="off" enterkeyhint="search" aria-label="Search menu">
                    <button type="button" id="searchClear" class="clear" hidden aria-label="Clear search"><i class="fa-solid fa-xmark"></i></button>
                    <button type="button" id="vegOnly" class="veg-toggle" aria-pressed="false"><span class="veg-mark"></span> Veg</button>
                </div>
                <nav class="cat-nav" aria-label="Menu sections">
                    @foreach ($sections as $s)<a href="#{{ $s['id'] }}" data-sec="{{ $s['id'] }}"><i class="fa-solid {{ $s['icon'] }}"></i>{{ $s['title'] }}</a>@endforeach
                </nav>
            </div>
            <div id="noMatch" class="text-center text-muted py-5" hidden>
                <i class="fa-solid fa-magnifying-glass fs-2 mb-2 d-block opacity-50"></i>
                No dishes match "<span id="noMatchQ"></span>".
            </div>

            @foreach ($sections as $s)
                <section class="menu-sec" id="{{ $s['id'] }}">
                    <h2><span class="om-sec-ic"><i class="fa-solid {{ $s['icon'] }}"></i></span>{{ $s['title'] }}<span class="om-count">{{ count($s['items']) }}</span></h2>
                    @foreach ($s['items'] as $item)
                        @php
                            $price = OrderService::priceOf($item);
                            $key = $s['type'].':'.$item->id;
                            $out = ! $item->is_available;
                        @endphp
                        <div class="o-item {{ $out ? 'is-out' : '' }}" data-search="{{ mb_strtolower($item->name.' '.$item->description.' '.$s['title']) }}" data-veg="{{ $item->is_veg ? 1 : 0 }}">
                            <div class="thumb">@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="" loading="lazy">@else<i class="fa-solid fa-bowl-food"></i>@endif</div>
                            <div class="min-w-0 flex-fill d-flex flex-column">
                                <div class="d-flex gap-2 align-items-start"><x-veg :veg="$item->is_veg" class="mt-1" /><div class="name">{{ $item->name }}</div></div>
                                @if ($item->description)<div class="desc mt-1">{{ $item->description }}</div>@endif
                                <div class="mt-auto pt-2 d-flex align-items-center justify-content-between gap-2">
                                    <div class="price">{{ $fmt($price) }}@if ($s['type'] === 'menu' && $item->hasSpecialPrice())<del>{{ $fmt($item->regular_price) }}</del>@endif</div>
                                    @if ($out)
                                        <span class="out-badge">Out of Stock</span>
                                    @elseif ($canOrder)
                                        <div class="qty-ctl" data-key="{{ $key }}" data-name="{{ $item->name }}" data-price="{{ $price }}" data-veg="{{ $item->is_veg ? 1 : 0 }}"></div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach
        @endif
    </div>
</div>

@if ($canOrder)
<button type="button" class="cart-bar" id="cartBar" hidden data-bs-toggle="modal" data-bs-target="#cartModal">
    <span class="om-bag"><i class="fa-solid fa-bag-shopping"></i></span>
    <div><div class="cnt" id="cartCount"></div><div class="amt" id="cartTotal"></div></div>
    <span class="go">View cart <i class="fa-solid fa-chevron-right ms-1"></i></span>
</button>

<div class="modal fade" id="cartModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sheet">
        <form class="modal-content" id="orderForm" action="{{ route('qr.order.place', $table->qr_token) }}">
            <div class="modal-header">
                <h5 class="modal-title">{{ $openOrder ? 'Add to order '.$openOrder->number() : ($groupOrder ? 'Add to table order '.$groupOrder->number() : 'Your order') }} · Table {{ $table->table_number }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($askGuests)
                    <button type="button" class="guest-row">
                        <i class="fa-solid fa-user-group text-primary"></i>
                        <span class="flex-fill text-start"><span id="guestRowText">How many persons?</span>@if ($table->isShared())<span class="d-block small text-muted" id="guestRowSeats"></span>@endif</span>
                        <span class="small fw-700 text-primary">Change</span>
                    </button>
                @endif
                <div id="cartLines"></div>
                <div class="d-flex justify-content-between fw-800 fs-5 mt-2 pt-2 border-top"><span>Total</span><span id="cartTotal2"></span></div>
                @unless ($openOrder || $groupOrder)
                    <div class="mt-3"><label class="form-label" for="oName">Your name <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="oName" name="customer_name" class="form-control" maxlength="100" autocomplete="given-name" placeholder="So the staff can call you"></div>
                @endunless
                <div class="mt-3"><label class="form-label" for="oNote">Cooking note <span class="text-muted fw-normal">(optional)</span></label>
                    <input id="oNote" name="note" class="form-control" maxlength="200" placeholder="e.g. less spicy, no onion"></div>
                <div class="form-hint mt-2"><i class="fa-solid fa-circle-info me-1"></i>Pay at the counter or to the staff after your meal.</div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-lg w-100" id="placeBtn"><i class="fa-solid fa-check"></i> Confirm order</button></div>
        </form>
    </div>
</div>
@endif

@if ($askGuests)
{{-- How many persons? --}}
<div class="modal fade" id="guestModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <div class="modal-content">
            @if ($table->isShared())
            <div class="modal-body text-center pt-4">
                <h5 class="mb-1">Choose your seat</h5>
                <p class="small text-muted mb-3">Public table · tap the free seat(s) for you and your friends. All selected seats share one bill.</p>
                <div id="seatPicker">@include('public.partials.seat-map', ['table' => $table, 'taken' => $table->takenSeatNumbers(), 'mine' => [], 'pick' => true])</div>
                <div class="small fw-700 mt-3" id="seatPickText">No seat selected</div>
            </div>
            <div class="modal-footer border-0 pt-0 flex-column gap-1">
                <button type="button" class="btn btn-primary btn-lg w-100" id="seatPickOk" disabled>Continue</button>
                <button type="button" class="btn btn-link text-muted w-100" data-bs-dismiss="modal" id="guestLater">Choose later</button>
            </div>
            @else
            <div class="modal-body text-center pt-4 gx">
                <div class="gx-ic"><i class="fa-solid fa-user-group"></i></div>
                <h5 class="gx-title">How many persons?</h5>
                <p class="gx-sub"><span class="gx-pill"><i class="fa-solid fa-chair"></i>Table {{ $table->table_number }}</span> seats up to {{ $table->capacity }} {{ \Illuminate\Support\Str::plural('person', $table->capacity) }}</p>
                <div class="guest-grid gx-grid {{ min($maxGuests, 12) <= 4 ? 'few' : '' }}">
                    @for ($n = 1; $n <= min($maxGuests, 12); $n++)
                        <button type="button" class="guest-opt gx-opt" data-guests="{{ $n }}" aria-label="{{ $n }} {{ \Illuminate\Support\Str::plural('person', $n) }}">
                            <span class="gx-check"><i class="fa-solid fa-check"></i></span>
                            <span class="gx-people">
                                @for ($p = 0; $p < min($n, 3); $p++)<i class="fa-solid fa-user"></i>@endfor
                                @if ($n > 3)<b>+</b>@endif
                            </span>
                            <span class="gx-num">{{ $n }}</span>
                            <span class="gx-label">{{ $n === 1 ? 'Just me' : 'Persons' }}</span>
                        </button>
                    @endfor
                </div>
                @if ($maxGuests > 12)
                    <div class="input-group mt-3 mx-auto" style="max-width:220px">
                        <input type="number" class="form-control text-center" id="guestMore" min="13" max="{{ $maxGuests }}" placeholder="More (up to {{ $maxGuests }})">
                        <button type="button" class="btn btn-primary" id="guestMoreOk">OK</button>
                    </div>
                @endif
            </div>
            <div class="modal-footer border-0 pt-0"><button type="button" class="btn gx-later w-100" data-bs-dismiss="modal" id="guestLater"><i class="fa-regular fa-clock"></i> Choose later</button></div>
            @endif
        </div>
    </div>
</div>
@endif
</x-rt-theme>
@endsection

@push('scripts')
<script>
$(function () {
    // Section chips follow the scroll position
    const $chips = $('.cat-nav a');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(entries => entries.forEach(e => {
            if (!e.isIntersecting) return;
            $chips.removeClass('active');
            const $a = $chips.filter('[href="#' + e.target.id + '"]').addClass('active');
            if ($a[0]) $a[0].scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        }), { rootMargin: '-190px 0px -60% 0px' });
        document.querySelectorAll('.menu-sec').forEach(s => io.observe(s));
    }

    // ------------------------------------------------ Menu search + veg filter (client-side, instant)
    const $items = $('.o-item'), $secs = $('.menu-sec');
    let vegOnly = false;
    function filterMenu() {
        const q = ($('#menuSearch').val() || '').trim().toLowerCase();
        const words = q.split(/\s+/).filter(Boolean);
        let any = false;
        $items.each(function () {
            const hay = this.dataset.search || '';
            this.hidden = !(words.every(w => hay.includes(w)) && (!vegOnly || this.dataset.veg === '1'));
        });
        $secs.each(function () {
            const visible = $(this).find('.o-item:not([hidden])').length > 0;
            this.hidden = !visible;
            $('.cat-nav a[data-sec="' + this.id + '"]').prop('hidden', !visible);
            any = any || visible;
        });
        $('#searchClear').prop('hidden', !q);
        $('#noMatchQ').text(q || 'Veg only');
        $('#noMatch').prop('hidden', any);
    }
    $('#menuSearch').on('input', filterMenu);
    $('#searchClear').on('click', () => $('#menuSearch').val('').trigger('input').trigger('focus'));
    $('#vegOnly').on('click', function () {
        vegOnly = !vegOnly;
        $(this).toggleClass('active', vegOnly).attr('aria-pressed', vegOnly ? 'true' : 'false');
        filterMenu();
    });

    @if ($canOrder)
    const STORE = 'mr-cart-{{ $table->qr_token }}';
    const MAX = {{ OrderService::MAX_QTY }};
    const symbol = @json(config('myrestaurant.currency_symbol', '₹'));
    const info = {};
    $('.qty-ctl').each(function () { info[this.dataset.key] = { name: this.dataset.name, price: parseFloat(this.dataset.price), veg: this.dataset.veg === '1' }; });

    let cart = {};
    try { cart = JSON.parse(localStorage.getItem(STORE) || '{}') || {}; } catch (e) { cart = {}; }
    // Drop anything no longer on the menu (sold out / removed since last visit)
    Object.keys(cart).forEach(k => { if (!info[k] || !(cart[k] > 0)) delete cart[k]; });

    const fmt = n => symbol + n.toLocaleString('en-IN', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
    const save = () => localStorage.setItem(STORE, JSON.stringify(cart));

    function control(key) {
        const q = cart[key] || 0;
        return q
            ? '<div class="stepper"><button type="button" data-dec="' + key + '" aria-label="Remove one"><i class="fa-solid fa-minus"></i></button><span class="n">' + q + '</span><button type="button" data-inc="' + key + '" aria-label="Add one"><i class="fa-solid fa-plus"></i></button></div>'
            : '<button type="button" class="add-btn" data-inc="' + key + '">ADD <i class="fa-solid fa-plus small"></i></button>';
    }

    function render() {
        $('.qty-ctl').each(function () { $(this).html(control(this.dataset.key)); });
        let count = 0, total = 0;
        const $lines = $('#cartLines').empty();
        Object.keys(cart).forEach(k => {
            const q = cart[k], it = info[k];
            count += q; total += q * it.price;
            const $l = $('<div class="cart-line"><span class="veg-dot"></span><div class="flex-fill min-w-0"><div class="fw-700 text-truncate nm"></div><div class="small text-muted pr"></div></div><div class="ctl"></div><div class="fw-800 text-end" style="min-width:64px"></div></div>');
            $l.find('.nm').text(it.name);
            $l.find('.pr').text(fmt(it.price));
            $l.find('.ctl').html(control(k));
            $l.children().last().text(fmt(q * it.price));
            $l.find('.veg-dot').replaceWith('<span class="veg-mark' + (it.veg ? '' : ' nonveg') + '"></span>');
            $lines.append($l);
        });
        if (!count) $lines.html('<p class="text-muted text-center my-3">Your cart is empty.</p>');
        $('#cartCount').text(count + (count === 1 ? ' item' : ' items'));
        $('#cartTotal, #cartTotal2').text(fmt(total));
        $('#cartBar').prop('hidden', !count);
        $('#placeBtn').prop('disabled', !count);
        save();
    }

    $(document).on('click', '[data-inc]', function () {
        const k = this.dataset.inc;
        cart[k] = Math.min(MAX, (cart[k] || 0) + 1);
        render();
        $('#cartBar').removeClass('bump'); void document.getElementById('cartBar').offsetWidth; $('#cartBar').addClass('bump');
        if (navigator.vibrate) navigator.vibrate(15);
    });
    $(document).on('click', '[data-dec]', function () {
        const k = this.dataset.dec;
        cart[k] = (cart[k] || 0) - 1;
        if (cart[k] <= 0) delete cart[k];
        render();
        if (!Object.keys(cart).length) bootstrap.Modal.getInstance(document.getElementById('cartModal'))?.hide();
    });

    // ------------------------------------------------ How many persons? / Which seats? (public table)
    const ASK_GUESTS = @json($askGuests), MAX_GUESTS = {{ $maxGuests }}, SHARED = @json($table->isShared());
    const GKEY = 'mr-guests-{{ $table->qr_token }}', SKEY = 'mr-seats-{{ $table->qr_token }}';
    const SEATS_URL = @json(route('qr.seats', $table->qr_token));
    let guests = parseInt(sessionStorage.getItem(GKEY) || '0', 10);
    if (!(guests >= 1 && guests <= MAX_GUESTS)) guests = 0;
    let seats = [];
    if (SHARED) {
        try { seats = (JSON.parse(sessionStorage.getItem(SKEY) || '[]') || []).map(Number).filter(n => n > 0); } catch (e) { seats = []; }
        // Drop seats someone else took since this phone chose them
        const takenNow = $('#seatPicker .seat.taken').map(function () { return +this.dataset.seat; }).get();
        seats = seats.filter(n => !takenNow.includes(n));
        guests = seats.length;
    }
    let picking = [], reopenCart = false;
    const modal = id => bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    const seatText = list => (list.length === 1 ? 'Seat ' : 'Seats ') + list.join(', ');

    function paintGuests() {
        if (!ASK_GUESTS) return;
        if (SHARED) {
            $('#guestChip span').text(seats.length ? seats.join(',') : '–');
            $('#guestRowText').text(seats.length ? seatText(seats) : 'Choose your seat');
            $('#guestRowSeats').text(seats.length ? seats.length + (seats.length === 1 ? ' person' : ' persons') + ' · one bill' : 'Tap to pick a free seat');
            return;
        }
        $('#guestChip span').text(guests || '–');
        $('#guestRowText').text(guests ? guests + (guests === 1 ? ' person' : ' persons') : 'How many persons?');
        $('.guest-opt').removeClass('active').filter('[data-guests="' + guests + '"]').addClass('active');
    }
    function setGuests(n) {
        guests = n;
        sessionStorage.setItem(GKEY, String(n));
        if (SHARED) sessionStorage.setItem(SKEY, JSON.stringify(seats));
        paintGuests();
        modal('guestModal').hide();
    }
    function askGuests(thenCart) {
        reopenCart = !!thenCart;
        const cartEl = document.getElementById('cartModal');
        if (cartEl.classList.contains('show')) {
            $(cartEl).one('hidden.bs.modal', () => modal('guestModal').show());
            modal('cartModal').hide();
        } else { modal('guestModal').show(); }
    }

    // Seat picker (public table)
    function paintPicker() {
        const sorted = picking.slice().sort((a, b) => a - b);
        $('#seatPicker .seat').each(function () { $(this).toggleClass('sel', picking.includes(+this.dataset.seat)); });
        $('#seatPickText').text(sorted.length ? seatText(sorted) + ' · ' + sorted.length + (sorted.length === 1 ? ' person' : ' persons') : 'No seat selected');
        $('#seatPickOk').prop('disabled', !sorted.length);
    }
    function refreshSeats() {
        return $.ajax({ url: SEATS_URL, dataType: 'json', cache: false, global: false }).done(r => {
            $('#seatPicker .seat').each(function () {
                const n = +this.dataset.seat, taken = r.taken.includes(n);
                $(this).toggleClass('taken', taken).toggleClass('free', !taken).prop('disabled', taken);
            });
            picking = picking.filter(n => !r.taken.includes(n));
            paintPicker();
        });
    }

    if (ASK_GUESTS) {
        $(document).on('click', '.guest-opt', function () { setGuests(parseInt(this.dataset.guests, 10)); });
        $('#guestMoreOk').on('click', () => {
            const n = parseInt($('#guestMore').val(), 10);
            if (n >= 1 && n <= MAX_GUESTS) setGuests(n); else toast('Enter a number from 1 to ' + MAX_GUESTS, 'error');
        });
        if (SHARED) {
            $(document).on('click', '#seatPicker .seat.free', function () {
                const n = +this.dataset.seat;
                picking = picking.includes(n) ? picking.filter(x => x !== n) : picking.concat(n);
                paintPicker();
                if (navigator.vibrate) navigator.vibrate(10);
            });
            $('#guestModal').on('show.bs.modal', () => { picking = seats.slice(); paintPicker(); refreshSeats(); });
            $('#seatPickOk').on('click', () => { seats = picking.slice().sort((a, b) => a - b); setGuests(seats.length); });
        }
        $('.guest-row').on('click', () => askGuests(true));
        $('#guestModal').on('hidden.bs.modal', () => { if (reopenCart) { reopenCart = false; modal('cartModal').show(); } });
        paintGuests();
        if (!guests) setTimeout(() => modal('guestModal').show(), 350); // ask right after scanning
    }

    $('#orderForm').on('submit', function (e) {
        e.preventDefault();
        const items = Object.keys(cart).map(k => ({ type: k.split(':')[0], id: parseInt(k.split(':')[1], 10), qty: cart[k] }));
        if (!items.length) return;
        if (ASK_GUESTS && !guests) { toast(SHARED ? 'Please choose your seat first.' : 'Please choose how many persons first.', 'info'); askGuests(true); return; }
        const $b = $('#placeBtn').addClass('is-loading').prop('disabled', true);
        const data = { items: items, customer_name: $('#oName').val() || '', note: $('#oNote').val() || '' };
        if (ASK_GUESTS) data.guests = guests;
        if (ASK_GUESTS && SHARED) data.seats = seats;
        $.post(this.getAttribute('action'), data)
            .done(r => {
                cart = {}; save();
                sessionStorage.removeItem(GKEY); sessionStorage.removeItem(SKEY);
                toast(r.message);
                window.location.href = r.redirect;
            })
            .fail(xhr => {
                ajaxError(xhr);
                $b.removeClass('is-loading').prop('disabled', false);
                // Someone grabbed the chosen seat a moment earlier: let the customer pick again.
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || '';
                if (SHARED && ASK_GUESTS && xhr.status === 422 && /seat/i.test(msg)) {
                    seats = []; guests = 0; sessionStorage.removeItem(SKEY); sessionStorage.removeItem(GKEY);
                    paintGuests(); askGuests(true);
                }
            });
    });

    render();
    @endif
});
</script>
@endpush
