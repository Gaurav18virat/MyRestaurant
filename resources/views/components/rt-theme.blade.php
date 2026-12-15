{{--
    Wraps a customer-facing page in the restaurant's own theme (colours, font, card style, dark mode).
    Used by the table-QR flow pages (table page, order menu, order status) so they match /r/{slug}.
--}}
@props(['restaurant'])
@php
    $themes = app(\App\Services\ThemeService::class);
    $rtTheme = $themes->settingsFor($restaurant);
    $rtCss = $themes->cssVariables($rtTheme);
@endphp
@push('head')
    @if ($rtTheme['font_family'] !== 'Plus Jakarta Sans')<link href="{{ \App\Services\ThemeService::fontUrl($rtTheme['font_family']) }}" rel="stylesheet">@endif
    <link href="{{ asset('css/restaurant-theme.css') }}?v=14" rel="stylesheet">
    <script src="{{ asset('js/rt-motion.js') }}?v=2" defer></script>
    <meta name="theme-color" content="{{ $rtTheme['primary_color'] }}">
@endpush
<div {{ $attributes->merge(['class' => 'rt-page rt-flow'.($rtTheme['mode'] === 'dark' ? ' dark' : '')]) }} style="{{ $rtCss }}">
    {{ $slot }}
</div>
