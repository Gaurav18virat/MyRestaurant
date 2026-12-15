@props(['name' => 'image', 'label' => 'Image', 'current' => null, 'ratio' => '4/3', 'hint' => 'JPG, PNG or WebP · max 4 MB', 'removable' => false])
<div class="mb-3">
    <label class="form-label">{{ $label }}</label>
    <label class="img-drop w-100" style="aspect-ratio: {{ $ratio }}" data-max-kb="{{ config('myrestaurant.images.max_kb') }}">
        @if ($current)<img src="{{ $current }}" alt="Current {{ strtolower($label) }}">@endif
        <span class="ph" @if($current) style="display:none" @endif><i class="fa-solid fa-cloud-arrow-up"></i>Tap to choose a photo</span>
        <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp">
    </label>
    <div class="d-flex justify-content-between align-items-center mt-1">
        <span class="form-hint m-0">{{ $hint }}</span>
        @if ($current && $removable)
            <label class="form-check small m-0"><input class="form-check-input" type="checkbox" name="remove_image" value="1"> Remove</label>
        @endif
    </div>
    @error($name)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
