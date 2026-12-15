@extends('layouts.owner')
@section('title', 'Regular menu')

@section('content')
<x-page-header title="Regular price menu" subtitle="Your permanent menu. Customers can see this any time.">
    <a href="{{ route('owner.menu-categories.index') }}" class="btn btn-light"><i class="fa-solid fa-layer-group"></i> Categories</a>
    <a href="{{ route('owner.menu.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add item</a>
</x-page-header>

<form class="card p-2 mb-3" method="GET">
    <div class="row g-2">
        <div class="col-7 col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search items"></div>
        <div class="col-5 col-md-4">
            <select name="category" class="form-select" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-none d-md-block"><button class="btn btn-light w-100">Filter</button></div>
    </div>
</form>

@if ($items->isEmpty())
    <div class="card"><x-empty icon="fa-book-open" title="No menu items yet" text="Add your regular dishes with prices. You can mark them unavailable any time.">
        <a href="{{ route('owner.menu.create') }}" class="btn btn-primary">Add first item</a>
    </x-empty></div>
@else
    <div class="row g-3">
        @foreach ($items as $item)
            <div class="col-md-6 col-xl-4">
                <div class="card p-3 h-100 {{ $item->is_available ? '' : 'is-out' }}" data-toggle-row>
                    <div class="d-flex gap-3">
                        <div class="food-card p-0 border-0 shadow-none bg-transparent"><div class="thumb" style="width:72px;height:72px">@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="">@else<i class="fa-solid fa-bowl-food"></i>@endif</div></div>
                        <div class="min-w-0 flex-fill">
                            <div class="d-flex gap-2 align-items-center"><x-veg :veg="$item->is_veg" /><span class="fw-700 text-truncate">{{ $item->name }}</span></div>
                            <div class="small text-muted">{{ $item->category?->name ?? 'Uncategorised' }}</div>
                            <div class="fw-800 mt-1">
                                @if ($item->hasSpecialPrice()){{ money($item->special_price) }} <del class="text-muted fw-normal small">{{ money($item->regular_price) }}</del>
                                @else{{ money($item->regular_price) }}@endif
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" @checked($item->is_available) data-toggle-url="{{ route('owner.menu.toggle', $item) }}" id="av{{ $item->id }}">
                            <label class="form-check-label small" for="av{{ $item->id }}">Available</label>
                        </div>
                        <div class="d-flex gap-1">
                            <a href="{{ route('owner.menu.edit', $item) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="{{ route('owner.menu.destroy', $item) }}">@csrf @method('DELETE')
                                <button class="btn btn-light btn-sm text-danger" data-confirm="Delete “{{ $item->name }}” from the menu?" data-confirm-ok="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
@endif
@endsection
