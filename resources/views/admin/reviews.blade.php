@extends('layouts.admin')
@section('title', 'Reviews')

@section('content')
<x-page-header title="Review moderation" subtitle="Only approved reviews are shown on restaurant pages." />

<div class="seg mb-3" style="max-width:520px">
    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $v)
        <a href="{{ route('admin.reviews.index', ['status' => $k]) }}" class="{{ $status === $k ? 'active' : '' }}">{{ $v }} <span class="text-muted">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<form method="GET" class="mb-3"><input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title or name"></form>

@forelse ($reviews as $rv)
    <div class="card p-3 mb-2" id="rv{{ $rv->id }}">
        <div class="d-flex justify-content-between gap-2 flex-wrap">
            <div>
                <div class="fw-700">{{ $rv->title }} <x-stars :rating="$rv->rating" class="small ms-1" /></div>
                <div class="small text-muted">{{ $rv->customer_name }} on <a href="{{ $rv->restaurant ? route('admin.restaurants.show', $rv->restaurant) : '#' }}">{{ $rv->restaurant?->name }}</a> · {{ $rv->created_at->diffForHumans() }}</div>
            </div>
            <div class="d-flex gap-1">
                @foreach (['approved' => ['Approve', 'btn-success', 'fa-check'], 'rejected' => ['Reject', 'btn-light text-danger', 'fa-xmark']] as $s => [$l, $c, $i])
                    @if ($rv->status !== $s)
                        <form method="POST" action="{{ route('admin.reviews.update', $rv) }}" data-ajax data-success="remove:#rv{{ $rv->id }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $s }}">
                            <button class="btn btn-sm {{ $c }}"><i class="fa-solid {{ $i }}"></i> {{ $l }}</button></form>
                    @endif
                @endforeach
                <form method="POST" action="{{ route('admin.reviews.destroy', $rv) }}" data-ajax data-success="remove:#rv{{ $rv->id }}">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-light" data-confirm="Permanently remove this review?" data-confirm-ok="Delete"><i class="fa-solid fa-trash"></i></button></form>
            </div>
        </div>
        <p class="small mt-2 mb-0" style="white-space:pre-line">{{ $rv->body }}</p>
        @if ($rv->imageUrl())<img src="{{ $rv->imageUrl() }}" alt="" class="rounded-3 mt-2" style="max-height:120px">@endif
    </div>
@empty
    <div class="card"><x-empty icon="fa-star" title="Nothing to moderate" /></div>
@endforelse
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
