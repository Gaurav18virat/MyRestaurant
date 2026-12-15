@extends('layouts.admin')
@section('title', 'Platform settings')

@section('content')
<x-page-header title="Platform settings" />
<form method="POST" action="{{ route('admin.settings.update') }}" class="card" style="max-width:760px">
    @csrf @method('PUT')
    <div class="card-body row g-3">
        <x-input name="site_name" label="Site name" :value="$settings['site_name']" col="col-md-6" required maxlength="60" />
        <x-input name="support_email" type="email" label="Support email" :value="$settings['support_email']" col="col-md-6" />
        <x-input name="tagline" label="Tagline" :value="$settings['tagline']" col="col-12" maxlength="160" />
        <x-input name="support_phone" label="Support phone" :value="$settings['support_phone']" col="col-md-6" />
        <div class="col-12">
            <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="allow_registrations" value="1" id="sReg" @checked($settings['allow_registrations'] === '1')><label class="form-check-label" for="sReg">Allow new restaurant registrations</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="auto_approve_reviews" value="1" id="sRev" @checked($settings['auto_approve_reviews'] === '1')><label class="form-check-label" for="sRev">Publish reviews without moderation</label></div>
        </div>
    </div>
    <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save settings</button></div>
</form>
@endsection
