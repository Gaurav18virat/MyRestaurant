@extends('layouts.owner')
@section('title', 'Notifications')

@section('content')
<x-page-header title="Notifications" />
<div class="card">
    <ul class="list-clean">
        @forelse ($notifications as $n)
            <li class="p-3 border-bottom d-flex gap-3">
                <span class="avatar"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }}"></i></span>
                <div class="flex-fill">
                    <div class="fw-700">{{ $n->data['title'] ?? 'Notification' }}</div>
                    <div class="small text-muted">{{ $n->data['message'] ?? '' }}</div>
                    <div class="small-xs text-muted mt-1">{{ $n->created_at->diffForHumans() }}</div>
                </div>
            </li>
        @empty
            <li><x-empty icon="fa-bell" title="No notifications" /></li>
        @endforelse
    </ul>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
