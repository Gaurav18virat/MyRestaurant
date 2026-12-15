@extends('layouts.owner')
@section('title', $item->exists ? 'Edit menu item' : 'Add menu item')

@section('content')
<x-page-header :title="$item->exists ? 'Edit menu item' : 'Add menu item'" subtitle="Regular price menu">
    <a href="{{ route('owner.menu.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>

<form method="POST" action="{{ $item->exists ? route('owner.menu.update', $item) : route('owner.menu.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card"><div class="card-body row g-3">
                <x-input name="name" label="Food name" :value="$item->name" col="col-md-8" required maxlength="150" />
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select name="menu_category_id" class="form-select">
                        <option value="">Uncategorised</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('menu_category_id', $item->menu_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    @if ($categories->isEmpty())<div class="form-hint"><a href="{{ route('owner.menu-categories.index') }}">Create categories</a> like Starters, Main Course.</div>@endif
                </div>
                <x-input name="description" type="textarea" label="Description" :value="$item->description" col="col-12" rows="3" maxlength="1000" />
                <x-input name="regular_price" type="number" label="Regular price" :value="$item->regular_price" col="col-6" prefix="{{ config('myrestaurant.currency_symbol') }}" step="0.01" min="0" required />
                <x-input name="special_price" type="number" label="Special price (optional)" :value="$item->special_price" col="col-6" prefix="{{ config('myrestaurant.currency_symbol') }}" step="0.01" min="0" hint="Shown as a discounted price." />
                <x-input name="sort_order" type="number" label="Display order" :value="$item->sort_order ?? 0" col="col-6 col-md-4" min="0" />
                <div class="col-12 d-flex flex-wrap gap-4">
                    <div class="form-check form-switch"><input type="hidden" name="is_veg" value="0"><input class="form-check-input" type="checkbox" name="is_veg" value="1" id="isVeg" @checked(old('is_veg', $item->is_veg))><label class="form-check-label" for="isVeg"><x-veg /> Vegetarian</label></div>
                    <div class="form-check form-switch"><input type="hidden" name="is_available" value="0"><input class="form-check-input" type="checkbox" name="is_available" value="1" id="isAv" @checked(old('is_available', $item->is_available))><label class="form-check-label" for="isAv">Available</label></div>
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <x-image-input name="image" label="Food image" :current="$item->imageUrl()" ratio="1/1" :removable="true" />
            </div></div>
        </div>
    </div>
    <div class="sticky-actions text-end"><button class="btn btn-primary btn-lg px-5">{{ $item->exists ? 'Save changes' : 'Add item' }}</button></div>
</form>
@endsection
