@extends('layouts.owner')
@section('title', 'Offers')

@section('content')
<x-page-header title="Offers" subtitle="Running offers appear on your page and in the New Updates feed.">
    <a href="{{ route('owner.offers.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New offer</a>
</x-page-header>

@if ($offers->isEmpty())
    <div class="card"><x-empty icon="fa-tags" title="No offers yet" text="Create a percentage or flat discount for a date range."><a href="{{ route('owner.offers.create') }}" class="btn btn-primary">Create offer</a></x-empty></div>
@else
    <div class="row g-3">
        @foreach ($offers as $o)
            @php
                $state = ! $o->is_active ? ['Inactive', 'secondary'] : ($o->end_date->toDateString() < $today ? ['Expired', 'danger'] : ($o->start_date->toDateString() > $today ? ['Scheduled', 'info'] : ['Running', 'success']));
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 overflow-hidden">
                    <div class="offer-card rounded-0" style="min-height:130px">
                        @if ($o->imageUrl())<img class="bg" src="{{ $o->imageUrl() }}" alt="">@endif
                        <span class="disc">{{ $o->discountLabel() }}</span>
                        <div class="fw-800">{{ $o->title }}</div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge badge-soft-{{ $state[1] }}">{{ $state[0] }}</span>
                            <span class="small text-muted">{{ $o->start_date->format('d M') }} – {{ $o->end_date->format('d M Y') }}</span>
                        </div>
                        @if ($o->description)<p class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($o->description, 100) }}</p>@endif
                        <div class="d-flex gap-2">
                            <a href="{{ route('owner.offers.edit', $o) }}" class="btn btn-light btn-sm flex-fill"><i class="fa-solid fa-pen"></i> Edit</a>
                            <form method="POST" action="{{ route('owner.offers.destroy', $o) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" data-confirm="Delete this offer?"><i class="fa-solid fa-trash"></i></button></form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $offers->links() }}</div>
@endif
@endsection
