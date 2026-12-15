@extends('layouts.owner')
@section('title', 'Announcements')

@section('content')
<x-page-header title="Announcements" subtitle="Short news for your customers — shown on your page and in New Updates." />
<div class="row g-3">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('owner.announcements.store') }}" class="card">
            @csrf
            <div class="card-header">New announcement</div>
            <div class="card-body">
                <x-input name="title" label="Title" required maxlength="150" />
                <x-input name="body" type="textarea" label="Message" required maxlength="2000" rows="4" />
                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="a_act" checked><label class="form-check-label" for="a_act">Publish now</label></div>
                <button class="btn btn-primary w-100">Publish</button>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        @forelse ($announcements as $a)
            <div class="card p-3 mb-2">
                <div class="d-flex justify-content-between gap-2">
                    <div>
                        <div class="fw-700">{{ $a->title }} @unless ($a->is_active)<span class="badge badge-soft-secondary ms-1">Hidden</span>@endunless</div>
                        <div class="small text-muted" style="white-space:pre-line">{{ $a->body }}</div>
                        <div class="small-xs text-muted mt-1">{{ $a->created_at->diffForHumans() }}</div>
                    </div>
                    <div class="d-flex gap-1 align-items-start">
                        <form method="POST" action="{{ route('owner.announcements.update', $a) }}">@csrf @method('PUT')
                            <input type="hidden" name="title" value="{{ $a->title }}"><input type="hidden" name="body" value="{{ $a->body }}">
                            @unless ($a->is_active)<input type="hidden" name="is_active" value="1">@endunless
                            <button class="btn btn-light btn-sm" title="{{ $a->is_active ? 'Hide' : 'Publish' }}"><i class="fa-solid {{ $a->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('owner.announcements.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" data-confirm="Delete this announcement?"><i class="fa-solid fa-trash"></i></button></form>
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><x-empty icon="fa-bullhorn" title="No announcements yet" /></div>
        @endforelse
        <div class="mt-3">{{ $announcements->links() }}</div>
    </div>
</div>
@endsection
