@props(['icon', 'label', 'value', 'color' => 'orange', 'sub' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card stat-card text-reset'.($href ? ' card-hover' : '')]) }}>
    <span class="ic ic-{{ $color }}"><i class="fa-solid {{ $icon }}"></i></span>
    <div class="min-w-0">
        <div class="val text-truncate">{{ $value }}</div>
        <div class="lbl">{{ $label }}</div>
        @if ($sub)<div class="small-xs text-muted mt-1">{{ $sub }}</div>@endif
    </div>
</{{ $tag }}>
