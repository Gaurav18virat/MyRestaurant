@extends('layouts.admin')
@section('title', 'Admins')

@section('content')
<x-page-header title="Admins & permissions" subtitle="Only the super admin can manage admin accounts.">
    <a href="{{ route('admin.admins.create') }}" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> New admin</a>
</x-page-header>
<div class="card">
    <table class="table table-cards">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Permissions</th><th>Last login</th><th>Status</th><th class="text-end"></th></tr></thead>
        <tbody>
        @foreach ($admins as $a)
            <tr>
                <td class="td-main" data-label="">{{ $a->name }}</td>
                <td data-label="Email">{{ $a->email }}</td>
                <td data-label="Role"><span class="badge {{ $a->isSuperAdmin() ? 'bg-dark' : 'badge-soft-info' }}">{{ $a->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</span></td>
                <td data-label="Permissions" class="small">{{ $a->isSuperAdmin() ? 'Everything' : (collect($a->permissions)->map(fn ($p) => \Illuminate\Support\Str::headline(str_replace('manage_', '', $p)))->implode(', ') ?: 'None') }}</td>
                <td data-label="Last login">{{ $a->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                <td data-label="Status"><x-status-badge :status="$a->is_active ? 'active' : 'inactive'" /></td>
                <td class="text-end" data-label="">
                    <a href="{{ route('admin.admins.edit', $a) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i></a>
                    @unless ($a->isSuperAdmin())
                        <form method="POST" action="{{ route('admin.admins.destroy', $a) }}" class="d-inline">@csrf @method('DELETE')
                            <button class="btn btn-light btn-sm text-danger" data-confirm="Delete admin {{ $a->name }}?"><i class="fa-solid fa-trash"></i></button></form>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
