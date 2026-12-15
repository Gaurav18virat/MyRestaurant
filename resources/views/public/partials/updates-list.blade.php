@if ($updates->isEmpty())
    <div class="card"><x-empty icon="fa-bell" title="No updates yet" text="New photos, offers and menu updates from restaurants will show up here." /></div>
@else
    <div class="row g-3">
        @foreach ($updates as $u)
            @php
                $m = $u['model'];
                $r = $m->restaurant;
                [$icon, $label, $title, $text, $img] = match ($u['type']) {
                    'offer' => ['fa-tags', 'New offer', $m->title.' · '.$m->discountLabel(), 'Valid till '.$m->end_date->format('d M'), $m->imageUrl()],
                    'photo' => ['fa-camera', 'New photo', $m->caption ?: 'New photo added', null, $m->imageUrl()],
                    'announcement' => ['fa-bullhorn', 'Announcement', $m->title, \Illuminate\Support\Str::limit($m->body, 90), null],
                    'menu' => ['fa-bowl-food', "Today's menu", $m->name, $m->mealLabel().' · '.money($m->price, false), $m->imageUrl()],
                };
            @endphp
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('restaurant.show', $r->slug) }}" class="card card-hover update-card p-3 d-flex flex-row gap-3 text-reset h-100">
                    <div class="thumb">@if ($img)<img src="{{ $img }}" alt="" loading="lazy">@else<i class="fa-solid {{ $icon }}"></i>@endif</div>
                    <div class="min-w-0">
                        <div class="small-xs fw-700 text-primary text-uppercase"><i class="fa-solid {{ $icon }} me-1"></i>{{ $label }}</div>
                        <div class="fw-700 text-truncate">{{ $title }}</div>
                        @if ($text)<div class="small text-muted text-truncate">{{ $text }}</div>@endif
                        <div class="small-xs text-muted mt-1">{{ $r->name }} · {{ $u['at']->diffForHumans() }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endif
