@extends('layouts.owner')
@section('title', "Today's menu")

@php
    $d = \Illuminate\Support\Carbon::parse($date);
    $isToday = $date === $restaurant->today();
@endphp

@section('content')
<x-page-header title="Today's special menu" subtitle="Decide what's available each day. Customers automatically see today's items.">
    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#copyModal"><i class="fa-regular fa-copy"></i> Copy a day</button>
    <a href="{{ route('owner.daily-menu.create', ['date' => $date]) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add item</a>
</x-page-header>

{{-- Date strip --}}
<div class="card p-2 mb-3">
    <div class="chip-scroller p-1 m-0">
        @for ($i = -1; $i <= 13; $i++)
            @php $day = $restaurant->now()->addDays($i); $ds = $day->toDateString(); @endphp
            <a href="{{ route('owner.daily-menu.index', ['date' => $ds]) }}" class="chip flex-column py-2 {{ $ds === $date ? 'active' : '' }}" style="min-width:64px;gap:0">
                <span class="small-xs text-uppercase opacity-75">{{ $i === 0 ? 'Today' : $day->format('D') }}</span>
                <span class="fw-800">{{ $day->format('d') }}</span>
                <span class="small-xs {{ ($scheduled[$ds] ?? 0) ? '' : 'opacity-0' }}">{{ $scheduled[$ds] ?? 0 }} items</span>
            </a>
        @endfor
        <form method="GET" class="d-flex align-items-center"><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Pick date"></form>
    </div>
</div>

<h2 class="h6 fw-800 mb-3">{{ $isToday ? 'Today · ' : '' }}{{ $d->format('l, d F Y') }}</h2>

@if ($items->isEmpty())
    <div class="card"><x-empty icon="fa-calendar-day" title="Nothing scheduled for this day" text="Add breakfast, lunch, dinner, snacks or beverages — or copy items from another day.">
        <a href="{{ route('owner.daily-menu.create', ['date' => $date]) }}" class="btn btn-primary">Add item</a>
    </x-empty></div>
@else
    @foreach (\App\Models\DailyMenuItem::MEAL_TYPES as $key => $meta)
        @continue(! isset($items[$key]))
        <div class="d-flex align-items-center justify-content-between mt-3 mb-2">
            <h3 class="h6 fw-800 m-0"><i class="fa-solid {{ $meta['icon'] }} text-primary me-2"></i>{{ $meta['label'] }} <span class="text-muted fw-normal">({{ $items[$key]->count() }})</span></h3>
            <a href="{{ route('owner.daily-menu.create', ['date' => $date, 'meal' => $key]) }}" class="small fw-700">+ Add</a>
        </div>
        <div class="row g-3">
            @foreach ($items[$key] as $item)
                <div class="col-md-6 col-xl-4">
                    <div class="card p-3 h-100 {{ $item->is_active ? '' : 'opacity-50' }}">
                        <div class="d-flex gap-3">
                            <div class="food-card p-0 border-0 shadow-none bg-transparent {{ $item->is_available ? '' : 'is-out' }}" data-toggle-row><div class="thumb" style="width:72px;height:72px">@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="">@else<i class="fa-solid fa-bowl-food"></i>@endif</div></div>
                            <div class="min-w-0 flex-fill">
                                <div class="d-flex gap-2 align-items-center"><x-veg :veg="$item->is_veg" /><span class="fw-700 text-truncate">{{ $item->name }}</span></div>
                                @if ($item->description)<div class="small text-muted text-truncate">{{ $item->description }}</div>@endif
                                <div class="fw-800 mt-1">{{ money($item->price) }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3 mt-3 pt-2 border-top">
                            <div class="form-check form-switch m-0" title="Out of stock when off">
                                <input class="form-check-input" type="checkbox" role="switch" id="st{{ $item->id }}" @checked($item->is_available) data-toggle-url="{{ route('owner.daily-menu.toggle', [$item, 'is_available']) }}">
                                <label class="form-check-label small" for="st{{ $item->id }}">In stock</label>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="ac{{ $item->id }}" @checked($item->is_active) data-toggle-url="{{ route('owner.daily-menu.toggle', [$item, 'is_active']) }}">
                                <label class="form-check-label small" for="ac{{ $item->id }}">Active</label>
                            </div>
                            <div class="ms-auto d-flex gap-1">
                                <a href="{{ route('owner.daily-menu.edit', $item) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i></a>
                                <form method="POST" action="{{ route('owner.daily-menu.destroy', $item) }}">@csrf @method('DELETE')
                                    <button class="btn btn-light btn-sm text-danger" data-confirm="Remove “{{ $item->name }}” from {{ $d->format('d M') }}?" data-confirm-ok="Remove"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
@endif

<div class="modal fade" id="copyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" method="POST" action="{{ route('owner.daily-menu.copy') }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Copy menu from another day</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-6"><label class="form-label">From</label><input type="date" name="from_date" class="form-control" value="{{ \Illuminate\Support\Carbon::parse($date)->subDay()->toDateString() }}" required></div>
                <div class="col-6"><label class="form-label">To</label><input type="date" name="to_date" class="form-control" value="{{ $date }}" required></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary w-100">Copy items</button></div>
        </form>
    </div>
</div>
@endsection
