@extends('layouts.public')
@section('title', 'New Updates')

@section('content')
<div class="container py-3">
    <h1 class="h4 mb-1">New Updates</h1>
    <p class="text-muted small mb-3">Fresh food photos, offers, announcements and today's menu from restaurants on {{ setting('site_name', 'MyRestaurant') }}.</p>
    @include('public.partials.updates-list', ['updates' => $updates])
</div>
@endsection
