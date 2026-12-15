@props(['item', 'daily' => false])
@php
    $out = ! $item->is_available;
    $img = $item->imageUrl();
@endphp
<div class="food-card {{ $out ? 'is-out' : '' }}">
    <div class="thumb">
        @if ($img)<img src="{{ $img }}" alt="{{ $item->name }}" loading="lazy">@else<i class="fa-solid fa-bowl-food"></i>@endif
    </div>
    <div class="min-w-0 flex-fill d-flex flex-column">
        <div class="d-flex align-items-start gap-2">
            <x-veg :veg="$item->is_veg" class="mt-1" />
            <div class="name">{{ $item->name }}</div>
        </div>
        @if ($item->description)<div class="desc mt-1">{{ $item->description }}</div>@endif
        <div class="mt-auto pt-2 d-flex align-items-center justify-content-between gap-2">
            <div class="price">
                @if ($daily)
                    {{ money($item->price, false) }}
                @elseif ($item->hasSpecialPrice())
                    {{ money($item->special_price, false) }}<del>{{ money($item->regular_price, false) }}</del>
                @else
                    {{ money($item->regular_price, false) }}
                @endif
            </div>
            @if ($out)<span class="out-badge">Out of Stock</span>
            @elseif (! $daily && $item->hasSpecialPrice())<span class="badge badge-soft-success">Special</span>@endif
        </div>
    </div>
</div>
