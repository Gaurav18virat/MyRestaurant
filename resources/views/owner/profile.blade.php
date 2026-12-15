@extends('layouts.owner')
@section('title', 'Restaurant profile')

@php $p = $restaurant->profile; @endphp

@section('content')
<x-page-header title="Restaurant profile" subtitle="This information appears on your public restaurant page.">
    @if ($restaurant->isOperational())<a href="{{ route('restaurant.show', $restaurant->slug) }}" target="_blank" class="btn btn-light"><i class="fa-solid fa-eye"></i> View page</a>@endif
</x-page-header>

<div class="row g-3">
    <div class="col-lg-4 order-lg-2">
        {{-- Logo & cover: separate uploads with preview / update / delete --}}
        @foreach (['logo' => ['Restaurant logo', '1/1', $p->logoUrl(), 'Square, min 100×100 px'], 'cover' => ['Cover image', '16/9', $p->coverUrl(), 'Landscape, min 600×250 px']] as $type => [$label, $ratio, $url, $hint])
            <div class="card mb-3">
                <div class="card-header">{{ $label }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('owner.profile.image', $type) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="img-drop w-100 mb-2" style="aspect-ratio: {{ $ratio }}; {{ $type === 'logo' ? 'max-width:200px;margin:0 auto;display:grid' : '' }}" data-max-kb="{{ config('myrestaurant.images.max_kb') }}">
                            @if ($url)<img src="{{ $url }}" alt="">@endif
                            <span class="ph" @if($url) style="display:none" @endif><i class="fa-solid fa-cloud-arrow-up"></i>Tap to choose</span>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
                        </label>
                        <div class="form-hint text-center mb-2">{{ $hint }} · JPG/PNG/WebP · max 4 MB</div>
                        <button class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-upload"></i> {{ $url ? 'Update' : 'Upload' }} {{ strtolower($label) }}</button>
                    </form>
                    @if ($url)
                        <form method="POST" action="{{ route('owner.profile.image.delete', $type) }}" class="mt-2">
                            @csrf @method('DELETE')
                            <button class="btn btn-light btn-sm w-100 text-danger" data-confirm="Remove the {{ strtolower($label) }}?" data-confirm-ok="Remove"><i class="fa-solid fa-trash"></i> Remove</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="col-lg-8">
        <form method="POST" action="{{ route('owner.profile.update') }}" class="card">
            @csrf @method('PUT')
            <div class="card-header">Basic details</div>
            <div class="card-body row g-3">
                <x-input name="name" label="Restaurant name" :value="$restaurant->name" col="col-md-7" required />
                <div class="col-md-5">
                    <label class="form-label">Category</label>
                    <select name="restaurant_category_id" class="form-select" required>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('restaurant_category_id', $restaurant->restaurant_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <x-input name="description" type="textarea" label="Description" :value="$p->description" col="col-12" rows="4" maxlength="2000" />
                <x-input name="phone" type="tel" label="Contact number" :value="$p->phone" col="col-md-6" />
                <x-input name="email" type="email" label="Contact email" :value="$p->email" col="col-md-6" />
            </div>

            <div class="card-header border-top">Address & map location</div>
            <div class="card-body row g-3">
                <x-input name="address" label="Full address" :value="$restaurant->address" col="col-md-8" required />
                <x-input name="city" label="City" :value="$restaurant->city" col="col-md-4" required />
                <x-input name="latitude" label="Latitude" :value="$p->latitude" col="col-6 col-md-4" inputmode="decimal" placeholder="e.g. 19.0760" />
                <x-input name="longitude" label="Longitude" :value="$p->longitude" col="col-6 col-md-4" inputmode="decimal" placeholder="e.g. 72.8777" />
                <div class="col-md-4 d-flex align-items-end"><button type="button" class="btn btn-light w-100" id="useLocation"><i class="fa-solid fa-location-crosshairs"></i> Use my location</button></div>
                <div class="col-12 form-hint mt-1">Tip: in Google Maps, long-press your restaurant and copy the coordinates. Customers use these for "Get Directions".</div>
                <div class="col-md-6">
                    <label class="form-label">Timezone</label>
                    <select name="timezone" class="form-select">
                        @foreach ($timezones as $tz)<option @selected(old('timezone', $restaurant->timezone) === $tz)>{{ $tz }}</option>@endforeach
                    </select>
                    <div class="form-hint">Used to calculate Open/Closed status and "today's" menu.</div>
                </div>
            </div>

            <div class="card-header border-top">Social media</div>
            <div class="card-body row g-3">
                <x-input name="instagram_url" type="url" label="Instagram" :value="$p->instagram_url" col="col-md-6" prefix='<i class="fa-brands fa-instagram"></i>' />
                <x-input name="facebook_url" type="url" label="Facebook" :value="$p->facebook_url" col="col-md-6" prefix='<i class="fa-brands fa-facebook"></i>' />
                <x-input name="twitter_url" type="url" label="X / Twitter" :value="$p->twitter_url" col="col-md-6" prefix='<i class="fa-brands fa-x-twitter"></i>' />
                <x-input name="website_url" type="url" label="Website" :value="$p->website_url" col="col-md-6" prefix='<i class="fa-solid fa-globe"></i>' />
                <x-input name="whatsapp_number" type="tel" label="WhatsApp number" :value="$p->whatsapp_number" col="col-md-6" prefix='<i class="fa-brands fa-whatsapp"></i>' placeholder="919876543210" />
            </div>
            <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save profile</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('#useLocation').on('click', function () {
    if (!navigator.geolocation) return toast('Location is not supported on this device.', 'error');
    const $b = $(this).addClass('is-loading');
    navigator.geolocation.getCurrentPosition(p => {
        $('[name=latitude]').val(p.coords.latitude.toFixed(7));
        $('[name=longitude]').val(p.coords.longitude.toFixed(7));
        $b.removeClass('is-loading'); toast('Location filled in. Remember to save.');
    }, () => { $b.removeClass('is-loading'); toast('Could not get your location.', 'error'); });
});
</script>
@endpush
