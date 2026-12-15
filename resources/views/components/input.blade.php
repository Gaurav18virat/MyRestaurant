@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'prefix' => null, 'col' => null])
@php
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $val = old($dotName, $value);
@endphp
<div class="{{ $col ?? 'mb-3' }}">
    @if ($label)<label class="form-label" for="f_{{ $dotName }}">{{ $label }}</label>@endif
    @if ($prefix)<div class="input-group">
        <span class="input-group-text">{!! $prefix !!}</span>@endif
    @if ($type === 'textarea')
        <textarea id="f_{{ $dotName }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($dotName) ? ' is-invalid' : '')]) }}>{{ $val }}</textarea>
    @else
        <input id="f_{{ $dotName }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" {{ $attributes->merge(['class' => 'form-control'.($errors->has($dotName) ? ' is-invalid' : '')]) }}>
    @endif
    @if ($prefix)</div>@endif
    @if ($hint)<div class="form-hint">{{ $hint }}</div>@endif
    @error($dotName)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
