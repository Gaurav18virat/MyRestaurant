@extends('layouts.auth')
@section('title', 'Register your restaurant')
@section('auth_class', 'wide')
@section('art_title', 'Bring your restaurant online in minutes.')

@section('content')
    <h1 class="h3 mb-1">Register your restaurant</h1>
    <p class="text-muted mb-4">Your listing goes live after a quick review by our team.</p>

    <form method="POST" action="{{ route('owner.register') }}" novalidate>
        @csrf
        <div class="row g-3">
            <x-input name="restaurant_name" label="Restaurant name" col="col-md-6" required maxlength="150" />
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="restaurant_category_id" class="form-select @error('restaurant_category_id') is-invalid @enderror" required>
                    <option value="">Choose…</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('restaurant_category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('restaurant_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-input name="owner_name" label="Owner name" col="col-md-6" required autocomplete="name" />
            <x-input name="mobile" type="tel" label="Mobile number" col="col-md-6" required inputmode="numeric" maxlength="13" placeholder="10-digit mobile" autocomplete="tel" />
            <x-input name="email" type="email" label="Email" col="col-12" required autocomplete="email" />
            <x-input name="address" label="Restaurant address" col="col-md-8" required />
            <x-input name="city" label="City" col="col-md-4" required />
            <x-input name="password" type="password" label="Password" col="col-md-6" required autocomplete="new-password" hint="At least 8 characters with letters and numbers." />
            <x-input name="password_confirmation" type="password" label="Confirm password" col="col-md-6" required autocomplete="new-password" />
            <input type="hidden" name="timezone" value="{{ old('timezone', config('app.timezone')) }}" id="tzField">
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" value="1" id="terms" @checked(old('terms'))>
                    <label class="form-check-label small" for="terms">I confirm the details are correct and agree to the platform terms.</label>
                </div>
                @error('terms')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        </div>
        <button class="btn btn-primary btn-lg w-100 mt-4">Submit registration</button>
        <p class="text-center small text-muted mt-3">Already registered? <a href="{{ route('owner.login') }}" class="fw-600">Log in</a></p>
    </form>
@endsection

@push('scripts')
<script>
    try { const tz = Intl.DateTimeFormat().resolvedOptions().timeZone; if (tz && !@json(old('timezone'))) document.getElementById('tzField').value = tz; } catch (e) {}
</script>
@endpush
