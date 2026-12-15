@extends('layouts.owner')
@section('title', 'Photo gallery')

@section('content')
<x-page-header title="Photo gallery" subtitle="New photos show up in the New Updates feed for customers." />

<form method="POST" action="{{ route('owner.gallery.store') }}" enctype="multipart/form-data" class="card mb-3">
    @csrf
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Choose photos (up to 10)</label>
                <input type="file" name="images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required data-multi-preview="#preview">
                <div class="form-hint">JPG, PNG or WebP · max 4 MB each · min 300×300 px</div>
            </div>
            <div class="col-md-4"><label class="form-label">Caption (optional)</label><input type="text" name="caption" class="form-control" maxlength="150"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="fa-solid fa-upload"></i> Upload</button></div>
        </div>
        <div class="gallery-grid mt-3" id="preview"></div>
    </div>
</form>

@if ($images->isEmpty())
    <div class="card"><x-empty icon="fa-images" title="No photos yet" text="Upload food and ambience photos to attract customers." /></div>
@else
    <div class="gallery-grid">
        @foreach ($images as $img)
            <div class="g-item" id="img{{ $img->id }}">
                <img src="{{ $img->imageUrl() }}" alt="{{ $img->caption }}" loading="lazy">
                <form method="POST" action="{{ route('owner.gallery.destroy', $img) }}" class="position-absolute top-0 end-0 m-1" data-ajax data-success="remove:#img{{ $img->id }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-light btn-icon btn-sm text-danger" style="width:32px;height:32px;min-height:32px" data-confirm="Delete this photo?" data-confirm-ok="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>
                </form>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $images->links() }}</div>
@endif
@endsection
