@props(['restaurant', 'status' => null])
@php $p = $restaurant->profile; @endphp
<a href="{{ route('restaurant.show', $restaurant->slug) }}" class="r-card">
    <div class="cover">
        @if ($p->coverUrl())<img src="{{ $p->coverUrl() }}" alt="{{ $restaurant->name }}" loading="lazy">@else<span class="ph"><i class="fa-solid fa-utensils"></i></span>@endif
        <div class="tags">
            @if ($status)
                <span class="open-pill {{ $status['is_open'] ? 'open' : 'closed' }}" style="background:rgba(255,255,255,.95)"><span class="status-dot {{ $status['is_open'] ? 'bg-success' : 'bg-danger' }}"></span>{{ $status['is_open'] ? 'Open' : 'Closed' }}</span>
            @endif
            @if ($restaurant->is_featured)<span class="glass-pill"><i class="fa-solid fa-crown text-warning"></i> Featured</span>@endif
        </div>
    </div>
    <div class="px-3 pb-3">
        <div class="d-flex align-items-end gap-2">
            @if ($p->logoUrl())<img class="logo" src="{{ $p->logoUrl() }}" alt="" loading="lazy">@else<span class="logo-ph">{{ mb_substr($restaurant->name, 0, 1) }}</span>@endif
            <div class="ms-auto pb-1">
                @if (($restaurant->reviews_count ?? 0) > 0)
                    <span class="rating-pill">{{ number_format($restaurant->rating, 1) }} <i class="fa-solid fa-star" style="font-size:.65rem"></i></span>
                @else
                    <span class="badge badge-soft-secondary">New</span>
                @endif
            </div>
        </div>
        <h3 class="h6 fw-800 mt-2 mb-1 text-truncate">{{ $restaurant->name }}</h3>
        <div class="small text-muted text-truncate"><i class="fa-solid fa-location-dot me-1"></i>{{ $restaurant->city }} · {{ $restaurant->category?->name }}</div>
        @if ($status)<div class="small-xs text-muted mt-1">{{ $status['detail'] }}</div>@endif
    </div>
</a>
