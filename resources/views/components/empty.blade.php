@props(['icon' => 'fa-inbox', 'title' => 'Nothing here yet', 'text' => null])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <div class="icon"><i class="fa-solid {{ $icon }}"></i></div>
    <h5>{{ $title }}</h5>
    @if ($text)<p class="small mb-3 mx-auto" style="max-width:360px">{{ $text }}</p>@endif
    {{ $slot }}
</div>
