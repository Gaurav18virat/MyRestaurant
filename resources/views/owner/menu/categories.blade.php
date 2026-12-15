@extends('layouts.owner')
@section('title', 'Menu categories')

@section('content')
<x-page-header title="Menu categories" subtitle="Group your regular menu, e.g. Starters, Main Course, Desserts.">
    <a href="{{ route('owner.menu.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Menu</a>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('owner.menu-categories.store') }}" class="card">
            @csrf
            <div class="card-header">New category</div>
            <div class="card-body">
                <x-input name="name" label="Name" required maxlength="100" />
                <x-input name="sort_order" type="number" label="Display order" value="0" min="0" />
                <button class="btn btn-primary w-100">Add category</button>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-cards">
                <thead><tr><th>Name</th><th>Order</th><th>Items</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($categories as $c)
                    <tr>
                        <td class="td-main" data-label="">{{ $c->name }}</td>
                        <td data-label="Order">{{ $c->sort_order }}</td>
                        <td data-label="Items">{{ $c->items_count }}</td>
                        <td class="text-end" data-label="">
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#editCat{{ $c->id }}"><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="{{ route('owner.menu-categories.destroy', $c) }}" class="d-inline">@csrf @method('DELETE')
                                <button class="btn btn-light btn-sm text-danger" data-confirm="Delete “{{ $c->name }}”? Its items will become uncategorised."><i class="fa-solid fa-trash"></i></button>
                            </form>
                            <div class="modal fade text-start" id="editCat{{ $c->id }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered modal-sheet"><form class="modal-content" method="POST" action="{{ route('owner.menu-categories.update', $c) }}">
                                    @csrf @method('PUT')
                                    <div class="modal-header"><h5 class="modal-title">Edit category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body">
                                        <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ $c->name }}" required maxlength="100"></div>
                                        <div><label class="form-label">Display order</label><input type="number" name="sort_order" class="form-control" value="{{ $c->sort_order }}" min="0"></div>
                                    </div>
                                    <div class="modal-footer"><button class="btn btn-primary w-100">Save</button></div>
                                </form></div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty icon="fa-layer-group" title="No categories yet" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
