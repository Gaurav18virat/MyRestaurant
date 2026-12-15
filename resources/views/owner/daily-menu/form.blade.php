@extends('layouts.owner')
@section('title', $item->exists ? "Edit today's item" : "Add today's item")

@section('content')
<x-page-header :title="$item->exists ? 'Edit daily menu item' : 'Add daily menu item'" subtitle="Today's special menu — scheduled for a specific date">
    <a href="{{ route('owner.daily-menu.index', ['date' => $item->menu_date?->toDateString()]) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>

<form method="POST" action="{{ $item->exists ? route('owner.daily-menu.update', $item) : route('owner.daily-menu.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-body row g-3">
                <x-input name="name" label="Food name" :value="$item->name" col="col-12" required maxlength="150" placeholder="e.g. Special Veg Thali" />
                <x-input name="description" type="textarea" label="Description" :value="$item->description" col="col-12" rows="3" maxlength="1000" />
                <div class="col-12">
                    <label class="form-label">Meal type</label>
                    <div class="seg flex-wrap">
                        @foreach (\App\Models\DailyMenuItem::MEAL_TYPES as $k => $m)
                            <input type="radio" class="btn-check" name="meal_type" id="mt{{ $k }}" value="{{ $k }}" @checked(old('meal_type', $item->meal_type) === $k) required>
                            <label class="btn btn-light btn-sm flex-fill" for="mt{{ $k }}"><i class="fa-solid {{ $m['icon'] }}"></i> {{ $m['label'] }}</label>
                        @endforeach
                    </div>
                </div>
                <x-input name="price" type="number" label="Price" :value="$item->price" col="col-6" prefix="{{ config('myrestaurant.currency_symbol') }}" step="0.01" min="0" required />
                <x-input name="menu_date" type="date" label="Date" :value="$item->menu_date?->toDateString()" col="col-6" required />
                @unless ($item->exists)
                    <x-input name="repeat_until" type="date" label="Repeat daily until (optional)" col="col-md-6" hint="Schedule the same item for every day up to this date (max 60 days)." />
                @endunless
                <div class="col-12 d-flex flex-wrap gap-4">
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_veg" value="1" id="isVeg" @checked(old('is_veg', $item->is_veg))><label class="form-check-label" for="isVeg">Vegetarian</label></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_available" value="1" id="isAv" @checked(old('is_available', $item->is_available))><label class="form-check-label" for="isAv">In stock</label></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="isAc" @checked(old('is_active', $item->is_active))><label class="form-check-label" for="isAc">Active (visible)</label></div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body"><x-image-input name="image" label="Food image" :current="$item->imageUrl()" ratio="1/1" :removable="true" /></div></div>
        </div>
    </div>
    <div class="sticky-actions text-end"><button class="btn btn-primary btn-lg px-5">{{ $item->exists ? 'Save changes' : 'Add to menu' }}</button></div>
</form>
@endsection
