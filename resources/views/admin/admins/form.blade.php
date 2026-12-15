@extends('layouts.admin')
@section('title', $admin->exists ? 'Edit admin' : 'New admin')

@section('content')
<x-page-header :title="$admin->exists ? 'Edit '.$admin->name : 'New admin'">
    <a href="{{ route('admin.admins.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
</x-page-header>
<form method="POST" action="{{ $admin->exists ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" class="card" style="max-width:760px">
    @csrf @if ($admin->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="name" label="Name" :value="$admin->name" col="col-md-6" required />
        <x-input name="email" type="email" label="Email" :value="$admin->email" col="col-md-6" required />
        <x-input name="mobile" label="Mobile (optional)" :value="$admin->mobile" col="col-md-6" />
        <div class="col-md-6"></div>
        <x-input name="password" type="password" :label="$admin->exists ? 'New password (leave blank to keep)' : 'Password'" col="col-md-6" :required="! $admin->exists" autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Confirm password" col="col-md-6" autocomplete="new-password" />
        @if (! $admin->isSuperAdmin())
            <div class="col-12">
                <label class="form-label">Permissions</label>
                <div class="row g-2">
                    @foreach (\App\Models\User::ADMIN_PERMISSIONS as $key => $label)
                        <div class="col-md-6"><div class="form-check p-2 ps-5 border rounded-3">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $key }}" id="p{{ $key }}" @checked(in_array($key, old('permissions', $admin->permissions ?? []), true))>
                            <label class="form-check-label small" for="p{{ $key }}">{{ $label }}</label>
                        </div></div>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="aAct" @checked($admin->is_active)><label class="form-check-label" for="aAct">Account active</label></div></div>
        @else
            <input type="hidden" name="is_active" value="1">
            <div class="col-12 small text-muted"><i class="fa-solid fa-crown text-warning me-1"></i>Super admin has every permission.</div>
        @endif
    </div>
    <div class="card-body border-top text-end"><button class="btn btn-primary px-4">Save</button></div>
</form>
@endsection
