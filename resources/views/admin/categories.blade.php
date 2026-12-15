@extends('layouts.admin')
@section('title', 'Categories')

@section('content')
<x-page-header title="Restaurant categories" subtitle="Used for registration, search filters and home page chips." />
<div class="row g-3">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="card">
            @csrf
            <div class="card-header">New category</div>
            <div class="card-body">
                <x-input name="name" label="Name" required maxlength="100" />
                <x-input name="icon" label="Font Awesome icon" placeholder="fa-pizza-slice" hint="Any free solid icon from fontawesome.com" />
                <x-input name="sort_order" type="number" label="Order" value="0" min="0" />
                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cAct" checked><label class="form-check-label" for="cAct">Active</label></div>
                <button class="btn btn-primary w-100">Create</button>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-cards">
                <thead><tr><th>Category</th><th>Restaurants</th><th>Order</th><th>Status</th><th class="text-end"></th></tr></thead>
                <tbody>
                @foreach ($categories as $c)
                    <tr>
                        <td class="td-main" data-label=""><i class="fa-solid {{ $c->icon ?: 'fa-bowl-food' }} text-primary me-2"></i>{{ $c->name }}</td>
                        <td data-label="Restaurants">{{ $c->restaurants_count }}</td>
                        <td data-label="Order">{{ $c->sort_order }}</td>
                        <td data-label="Status"><x-status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
                        <td class="text-end" data-label="">
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#cat{{ $c->id }}"><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline">@csrf @method('DELETE')
                                <button class="btn btn-light btn-sm text-danger" data-confirm="Delete category {{ $c->name }}?"><i class="fa-solid fa-trash"></i></button></form>
                            <div class="modal fade text-start" id="cat{{ $c->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sheet">
                                <form class="modal-content" method="POST" action="{{ route('admin.categories.update', $c) }}">@csrf @method('PUT')
                                    <div class="modal-header"><h5 class="modal-title">Edit category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body">
                                        <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ $c->name }}" required></div>
                                        <div class="mb-3"><label class="form-label">Icon</label><input name="icon" class="form-control" value="{{ $c->icon }}"></div>
                                        <div class="mb-3"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="{{ $c->sort_order }}"></div>
                                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ca{{ $c->id }}" @checked($c->is_active)><label class="form-check-label" for="ca{{ $c->id }}">Active</label></div>
                                    </div>
                                    <div class="modal-footer"><button class="btn btn-primary w-100">Save</button></div>
                                </form></div></div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
