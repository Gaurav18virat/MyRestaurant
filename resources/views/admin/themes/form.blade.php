@extends('layouts.admin')
@section('title', $theme->exists ? 'Edit theme' : 'New theme')

@php $s = array_merge(\App\Services\ThemeService::FALLBACK, $theme->settings ?? []); @endphp

@section('content')
<x-page-header :title="$theme->exists ? 'Edit '.$theme->name : 'New theme preset'">
    <a href="{{ route('admin.themes.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>
<form method="POST" action="{{ $theme->exists ? route('admin.themes.update', $theme) : route('admin.themes.store') }}" class="card">
    @csrf @if ($theme->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="name" label="Preset name" :value="$theme->name" col="col-md-6" required />
        <div class="col-md-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="tAct" @checked($theme->is_active)><label class="form-check-label" for="tAct">Available to restaurants</label></div></div>
        @foreach (['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'background_color' => 'Background', 'text_color' => 'Text', 'button_color' => 'Button'] as $k => $l)
            <div class="col-6 col-md-2"><label class="form-label small">{{ $l }}</label><input type="color" name="settings[{{ $k }}]" value="{{ old('settings.'.$k, $s[$k]) }}" class="form-control form-control-color w-100"></div>
        @endforeach
        <div class="col-md-3"><label class="form-label">Font</label><select name="settings[font_family]" class="form-select">@foreach (\App\Models\RestaurantTheme::FONTS as $f)<option @selected($s['font_family'] === $f)>{{ $f }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Card style</label><select name="settings[card_style]" class="form-select">@foreach (\App\Models\RestaurantTheme::CARD_STYLES as $c)<option @selected($s['card_style'] === $c)>{{ $c }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Header style</label><select name="settings[header_style]" class="form-select">@foreach (\App\Models\RestaurantTheme::HEADER_STYLES as $c)<option @selected($s['header_style'] === $c)>{{ $c }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Mode</label><select name="settings[mode]" class="form-select"><option @selected($s['mode'] === 'light')>light</option><option @selected($s['mode'] === 'dark')>dark</option></select></div>
    </div>
    <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save preset</button></div>
</form>
@endsection
