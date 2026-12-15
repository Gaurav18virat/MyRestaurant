@extends('layouts.owner')
@section('title', 'Reviews')

@section('content')
<x-page-header title="Customer reviews" subtitle="Reviews are moderated by the platform before they appear publicly." />

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card p-4 text-center h-100">
            <div class="display-5 fw-800">{{ $total ? number_format($average, 1) : '–' }}</div>
            <x-stars :rating="$average" class="fs-5" />
            <div class="small text-muted mt-1">{{ $total }} published {{ \Illuminate\Support\Str::plural('review', $total) }}</div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card p-3 h-100">
            @for ($s = 5; $s >= 1; $s--)
                @php $c = $distribution[$s] ?? 0; $pct = $total ? round($c / $total * 100) : 0; @endphp
                <a href="{{ request()->fullUrlWithQuery(['rating' => $s, 'page' => null]) }}" class="d-flex align-items-center gap-2 small text-reset mb-1">
                    <span style="width:28px">{{ $s }}★</span>
                    <div class="progress flex-fill" style="height:8px"><div class="progress-bar bg-warning" style="width: {{ $pct }}%"></div></div>
                    <span class="text-muted" style="width:32px">{{ $c }}</span>
                </a>
            @endfor
        </div>
    </div>
</div>

<div class="seg mb-3" style="max-width:480px">
    <a href="{{ route('owner.reviews.index') }}" class="{{ ! request('status') && ! request('rating') ? 'active' : '' }}">All</a>
    @foreach (['approved' => 'Published', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $k => $v)
        <a href="{{ route('owner.reviews.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $v }}</a>
    @endforeach
</div>

@forelse ($reviews as $rv)
    <div class="card p-3 mb-2">
        <div class="d-flex justify-content-between gap-2">
            <div class="d-flex gap-2"><span class="avatar">{{ mb_strtoupper(mb_substr($rv->customer_name, 0, 1)) }}</span>
                <div><div class="fw-700">{{ $rv->customer_name }}</div><x-stars :rating="$rv->rating" class="small" /></div></div>
            <div class="text-end"><x-status-badge :status="$rv->status" /><div class="small-xs text-muted mt-1">{{ $rv->created_at->format('d M Y') }}</div></div>
        </div>
        <div class="fw-700 mt-2">{{ $rv->title }}</div>
        <p class="small text-muted mb-0" style="white-space:pre-line">{{ $rv->body }}</p>
        @if ($rv->imageUrl())<img src="{{ $rv->imageUrl() }}" alt="" class="rounded-3 mt-2" style="max-height:120px">@endif
    </div>
@empty
    <div class="card"><x-empty icon="fa-star" title="No reviews here yet" /></div>
@endforelse
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
