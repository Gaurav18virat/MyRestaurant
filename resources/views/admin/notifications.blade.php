@extends('layouts.admin')
@section('title', 'Notifications')

@section('content')
<x-page-header title="Notifications">
    <form method="POST" action="{{ route('admin.notifications.read') }}">@csrf<button class="btn btn-light"><i class="fa-solid fa-check-double"></i> Mark all read</button></form>
</x-page-header>
<div class="card">
    <ul class="list-clean">
        @forelse ($notifications as $n)
            <li class="p-3 border-bottom d-flex gap-3 {{ $n->read_at ? '' : 'bg-primary-soft' }}">
                <span class="avatar"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }}"></i></span>
                <a href="{{ $n->data['url'] ?? '#' }}" class="flex-fill text-reset">
                    <div class="fw-700">{{ $n->data['title'] ?? 'Notification' }}</div>
                    <div class="small text-muted">{{ $n->data['message'] ?? '' }}</div>
                    <div class="small-xs text-muted mt-1">{{ $n->created_at->diffForHumans() }}</div>
                </a>
            </li>
        @empty
            <li><x-empty icon="fa-bell" title="No notifications" /></li>
        @endforelse
    </ul>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
