@extends('layouts.public')
@section('title', 'Offline')

@section('content')
<div class="container py-5">
    <div class="card"><x-empty icon="fa-wifi" title="You're offline" text="Check your internet connection and try again.">
        <button class="btn btn-primary" onclick="location.reload()">Retry</button>
    </x-empty></div>
</div>
@endsection
