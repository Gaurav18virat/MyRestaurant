@extends('layouts.owner')
@section('title', 'Theme')

@push('head')
    <link href="{{ asset('css/restaurant-theme.css') }}?v=1" rel="stylesheet">
    @foreach (\App\Models\RestaurantTheme::FONTS as $f)
        @if ($f !== 'Plus Jakarta Sans')<link href="{{ \App\Services\ThemeService::fontUrl($f) }}" rel="stylesheet">@endif
    @endforeach
@endpush

@section('content')
<x-page-header title="Theme customization" subtitle="Style your public restaurant page. Changes preview live — nothing is saved until you click Save.">
    <a href="{{ route('restaurant.show', $restaurant->slug) }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-eye"></i> View live page</a>
</x-page-header>

<form method="POST" action="{{ route('owner.theme.update') }}" id="themeForm">
    @csrf @method('PUT')
    <input type="hidden" name="theme_preset_id" value="{{ $currentPreset }}">
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header">Predefined themes</div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach ($presets as $p)
                            <div class="col-6">
                                <div class="card preset-card p-2 {{ $currentPreset == $p->id ? 'active' : '' }}" data-preset='@json(['id' => $p->id] + $p->settings)'>
                                    <div class="d-flex gap-1 mb-1">
                                        @foreach (['primary_color', 'secondary_color', 'background_color', 'button_color'] as $k)<span class="color-swatch" style="background: {{ $p->settings[$k] ?? '#fff' }}"></span>@endforeach
                                    </div>
                                    <div class="small fw-700">{{ $p->name }} @if ($p->is_default)<span class="badge badge-soft-primary">Default</span>@endif</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Colors</div>
                <div class="card-body row g-3">
                    @foreach (['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'background_color' => 'Background', 'text_color' => 'Text', 'button_color' => 'Buttons'] as $k => $label)
                        <div class="col-6 col-md-4">
                            <label class="form-label small">{{ $label }}</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" class="form-control form-control-color" name="{{ $k }}" value="{{ old($k, $settings[$k]) }}" data-var="{{ $k }}">
                                <code class="small hex">{{ old($k, $settings[$k]) }}</code>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">Style</div>
                <div class="card-body row g-3">
                    <div class="col-12">
                        <label class="form-label">Mode</label>
                        <div class="seg">
                            @foreach (['light' => 'Light', 'dark' => 'Dark'] as $k => $v)
                                <input type="radio" class="btn-check" name="mode" id="mode{{ $k }}" value="{{ $k }}" @checked($settings['mode'] === $k)><label class="btn btn-light btn-sm flex-fill" for="mode{{ $k }}"><i class="fa-solid {{ $k === 'dark' ? 'fa-moon' : 'fa-sun' }}"></i> {{ $v }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Font</label>
                        <select name="font_family" class="form-select">@foreach (\App\Models\RestaurantTheme::FONTS as $f)<option @selected($settings['font_family'] === $f) style="font-family:'{{ $f }}'">{{ $f }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Card style</label>
                        <select name="card_style" class="form-select">@foreach (\App\Models\RestaurantTheme::CARD_STYLES as $s)<option value="{{ $s }}" @selected($settings['card_style'] === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Header style</label>
                        <select name="header_style" class="form-select">@foreach (\App\Models\RestaurantTheme::HEADER_STYLES as $s)<option value="{{ $s }}" @selected($settings['header_style'] === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card p-2 position-sticky" style="top:80px">
                <div class="small fw-700 text-muted px-2 pt-1 pb-2"><i class="fa-solid fa-mobile-screen me-1"></i> Live preview</div>
                <div class="rounded-4 overflow-hidden border" style="max-width:420px;margin:0 auto;width:100%">
                    <div class="rt-page" id="preview" style="min-height:auto">
                        <section class="rt-hero" id="pvHero">
                            <div class="cover" style="height:150px">@if ($restaurant->profile->coverUrl())<img src="{{ $restaurant->profile->coverUrl() }}" alt="">@endif</div>
                            <div class="container info" style="margin-top:-44px">
                                <div class="head d-flex align-items-end gap-3">
                                    @if ($restaurant->profile->logoUrl())<img src="{{ $restaurant->profile->logoUrl() }}" class="rt-logo" style="width:76px;height:76px" alt="">@else<div class="rt-logo-ph" style="width:76px;height:76px">{{ mb_substr($restaurant->name, 0, 1) }}</div>@endif
                                </div>
                                <h3 class="h5 mt-2 mb-0">{{ $restaurant->name }}</h3>
                                <div class="small text-muted">{{ $restaurant->category?->name }} · {{ $restaurant->city }}</div>
                                <div class="actions d-flex gap-2 mt-2"><span class="btn btn-rt btn-sm"><i class="fa-solid fa-diamond-turn-right"></i> Directions</span><span class="btn btn-rt-outline btn-sm">Call</span></div>
                            </div>
                        </section>
                        <div class="container py-3">
                            <div class="meal-head mt-0"><span class="ic"><i class="fa-solid fa-bowl-rice"></i></span><div><h3>Lunch</h3><div class="time">12:00 PM – 3:30 PM</div></div></div>
                            <div class="food-card mb-2"><div class="thumb" style="width:72px;height:72px"><i class="fa-solid fa-bowl-food"></i></div><div><div class="d-flex gap-2"><x-veg /><span class="name">Special Thali</span></div><div class="desc">Dal, sabzi, roti, rice & sweet</div><div class="price mt-1">{{ money(180, false) }}</div></div></div>
                            <div class="food-card is-out"><div class="thumb" style="width:72px;height:72px"><i class="fa-solid fa-drumstick-bite"></i></div><div><div class="d-flex gap-2"><x-veg :veg="false" /><span class="name">Chicken Biryani</span></div><div class="desc">Slow-cooked dum biryani</div><div class="price mt-1">{{ money(260, false) }}</div></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="sticky-actions text-end"><button class="btn btn-primary btn-lg px-5"><i class="fa-solid fa-floppy-disk"></i> Save theme</button></div>
</form>
@endsection

@push('scripts')
<script>
$(function () {
    const $f = $('#themeForm'), $pv = $('#preview'), $hero = $('#pvHero');
    function v(n) { return $f.find('[name=' + n + ']').filter(function () { return this.type !== 'radio' || this.checked; }).val(); }
    function apply() {
        const card = v('card_style'), dark = v('mode') === 'dark';
        const radius = card === 'sharp' ? '4px' : (card === 'rounded' ? '20px' : '14px');
        const shadow = card === 'elevated' ? '0 12px 32px rgba(0,0,0,.12)' : (card === 'rounded' ? '0 4px 18px rgba(0,0,0,.06)' : 'none');
        const vars = {
            '--rt-primary': v('primary_color'), '--rt-secondary': v('secondary_color'), '--rt-bg': v('background_color'),
            '--rt-text': v('text_color'), '--rt-button': v('button_color'), '--rt-font': "'" + v('font_family') + "', system-ui, sans-serif",
            '--rt-radius': radius, '--rt-shadow': shadow,
            '--rt-border': card === 'outline' ? '1px solid ' + v('primary_color') + '55' : '1px solid rgba(0,0,0,.04)',
            '--rt-surface': dark ? 'rgba(255,255,255,.06)' : '#ffffff', '--rt-muted': dark ? 'rgba(255,255,255,.62)' : 'rgba(0,0,0,.55)'
        };
        Object.entries(vars).forEach(([k, val]) => $pv[0].style.setProperty(k, val));
        $pv.toggleClass('dark', dark);
        $hero.removeClass('cover compact centered').addClass(v('header_style'));
        $f.find('input[type=color]').each(function () { $(this).siblings('.hex').text(this.value); });
    }
    $f.on('input change', 'input, select', function () {
        if (!$(this).is('[name=theme_preset_id]')) { /* manual tweak keeps preset reference */ }
        apply();
    });
    $('.preset-card').on('click', function () {
        const p = $(this).data('preset');
        $('.preset-card').removeClass('active'); $(this).addClass('active');
        $f.find('[name=theme_preset_id]').val(p.id);
        ['primary_color', 'secondary_color', 'background_color', 'text_color', 'button_color', 'font_family', 'card_style', 'header_style'].forEach(k => { if (p[k]) $f.find('[name=' + k + ']').val(p[k]); });
        if (p.mode) $f.find('[name=mode][value=' + p.mode + ']').prop('checked', true);
        apply();
        toast('Preset applied to preview — click Save to publish.', 'info');
    });
    apply();
});
</script>
@endpush
