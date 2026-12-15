@extends('layouts.admin')
@section('title', 'Edit '.$restaurant->name)

@section('content')
<x-page-header :title="'Edit '.$restaurant->name">
    <a href="{{ route('admin.restaurants.show', $restaurant) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>

<form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}" class="card">
    @csrf @method('PUT')
    <div class="card-body row g-3">
        <x-input name="name" label="Restaurant name" :value="$restaurant->name" col="col-md-6" required />
        <div class="col-md-6"><label class="form-label">Category</label>
            <select name="restaurant_category_id" class="form-select"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('restaurant_category_id', $restaurant->restaurant_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <x-input name="address" label="Address" :value="$restaurant->address" col="col-md-8" required />
        <x-input name="city" label="City" :value="$restaurant->city" col="col-md-4" required />
        <div class="col-md-4"><label class="form-label">Timezone</label>
            <select name="timezone" class="form-select">@foreach ($timezones as $tz)<option @selected(old('timezone', $restaurant->timezone) === $tz)>{{ $tz }}</option>@endforeach</select></div>
        <x-input name="latitude" label="Latitude" :value="$restaurant->profile->latitude" col="col-6 col-md-4" />
        <x-input name="longitude" label="Longitude" :value="$restaurant->profile->longitude" col="col-6 col-md-4" />
        <x-input name="phone" label="Contact number" :value="$restaurant->profile->phone" col="col-md-4" />
        <x-input name="description" type="textarea" label="Description" :value="$restaurant->profile->description" col="col-12" rows="3" />
        <x-input name="owner_name" label="Owner name" :value="$restaurant->owner->name" col="col-md-6" required />
        <x-input name="owner_email" type="email" label="Owner email (login)" :value="$restaurant->owner->email" col="col-md-6" required />
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" @checked($restaurant->is_featured)><label class="form-check-label" for="feat">Featured on the home page</label></div></div>
    </div>
    <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save changes</button></div>
</form>
@endsection
