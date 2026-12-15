@extends('layouts.owner')
@section('title', $offer->exists ? 'Edit offer' : 'New offer')

@section('content')
<x-page-header :title="$offer->exists ? 'Edit offer' : 'New offer'">
    <a href="{{ route('owner.offers.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>

<form method="POST" action="{{ $offer->exists ? route('owner.offers.update', $offer) : route('owner.offers.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($offer->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8"><div class="card"><div class="card-body row g-3">
            <x-input name="title" label="Offer title" :value="$offer->title" col="col-12" required maxlength="150" placeholder="Weekend Biryani Fest" />
            <x-input name="description" type="textarea" label="Description" :value="$offer->description" col="col-12" rows="3" maxlength="1000" />
            <div class="col-md-6">
                <label class="form-label">Discount type</label>
                <select name="discount_type" class="form-select" required>
                    <option value="percentage" @selected(old('discount_type', $offer->discount_type) === 'percentage')>Percentage (%)</option>
                    <option value="fixed" @selected(old('discount_type', $offer->discount_type) === 'fixed')>Fixed amount ({{ config('myrestaurant.currency_symbol') }})</option>
                </select>
            </div>
            <x-input name="discount_value" type="number" label="Discount value" :value="$offer->discount_value" col="col-md-6" step="0.01" min="1" required />
            <x-input name="start_date" type="date" label="Start date" :value="$offer->start_date?->toDateString()" col="col-6" required />
            <x-input name="end_date" type="date" label="End date" :value="$offer->end_date?->toDateString()" col="col-6" required />
            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $offer->is_active))><label class="form-check-label" for="act">Active</label></div></div>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body"><x-image-input name="image" label="Offer image" :current="$offer->imageUrl()" ratio="16/10" :removable="true" /></div></div></div>
    </div>
    <div class="sticky-actions text-end"><button class="btn btn-primary btn-lg px-5">{{ $offer->exists ? 'Save offer' : 'Create offer' }}</button></div>
</form>
@endsection
