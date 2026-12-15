@extends('layouts.admin')
@section('title', 'Default themes')

@section('content')
<x-page-header title="Default themes" subtitle="Presets restaurants can choose from. The default is applied to new restaurants.">
    <a href="{{ route('admin.themes.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New preset</a>
</x-page-header>
<div class="row g-3">
    @foreach ($themes as $t)
        @php $s = $t->settings; @endphp
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100 overflow-hidden">
                <div class="p-3" style="background: {{ $s['background_color'] ?? '#fff' }}; color: {{ $s['text_color'] ?? '#000' }}; font-family: '{{ $s['font_family'] ?? 'inherit' }}'">
                    <div class="rounded-3 mb-2" style="height:60px;background:linear-gradient(135deg, {{ $s['primary_color'] ?? '#f50' }}, {{ $s['secondary_color'] ?? '#333' }})"></div>
                    <div class="fw-800">{{ $t->name }}</div>
                    <span class="btn btn-sm mt-2" style="background: {{ $s['button_color'] ?? '#f50' }}; color:#fff">Button</span>
                </div>
                <div class="card-body d-flex align-items-center gap-2">
                    @if ($t->is_default)<span class="badge badge-soft-primary">Default</span>@endif
                    @unless ($t->is_active)<span class="badge badge-soft-secondary">Inactive</span>@endunless
                    <span class="small text-muted">{{ ucfirst($s['mode'] ?? 'light') }} · {{ $s['card_style'] ?? '' }}</span>
                    <div class="ms-auto d-flex gap-1">
                        @unless ($t->is_default)
                            <form method="POST" action="{{ route('admin.themes.default', $t) }}">@csrf<button class="btn btn-light btn-sm" title="Make default"><i class="fa-solid fa-star"></i></button></form>
                        @endunless
                        <a href="{{ route('admin.themes.edit', $t) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i></a>
                        @unless ($t->is_default)
                            <form method="POST" action="{{ route('admin.themes.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger" data-confirm="Delete preset {{ $t->name }}?"><i class="fa-solid fa-trash"></i></button></form>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
