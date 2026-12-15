@props(['rating' => 0])
@php $r = (float) $rating; @endphp
<span {{ $attributes->merge(['class' => 'stars']) }} aria-label="{{ number_format($r, 1) }} out of 5">
    @for ($i = 1; $i <= 5; $i++)
        @if ($r >= $i)<i class="fa-solid fa-star"></i>@elseif ($r >= $i - 0.5)<i class="fa-solid fa-star-half-stroke"></i>@else<i class="fa-solid fa-star off"></i>@endif
    @endfor
</span>
