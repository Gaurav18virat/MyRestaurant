@extends('layouts.public')
@section('title', $restaurant->name)
@section('description', \Illuminate\Support\Str::limit($profile->description ?: $restaurant->name.' in '.$restaurant->city.' — today\'s menu, prices, offers and opening hours.', 155))
@section('theme_color', $theme['primary_color'])
@section('hide_topbar', true)

@push('head')
    @if ($theme['font_family'] !== 'Plus Jakarta Sans')<link href="{{ \App\Services\ThemeService::fontUrl($theme['font_family']) }}" rel="stylesheet">@endif
    <link href="{{ asset('css/restaurant-theme.css') }}?v=14" rel="stylesheet">
    <script src="{{ asset('js/rt-motion.js') }}?v=2" defer></script>
    <meta property="og:title" content="{{ $restaurant->name }}">
    <meta property="og:description" content="Today's menu & offers at {{ $restaurant->name }}, {{ $restaurant->city }}">
    @if ($profile->coverUrl())<meta property="og:image" content="{{ $profile->coverUrl() }}">@endif
@endpush

@php
    $todayHours = $restaurant->hours->firstWhere('day_of_week', $today->dayOfWeek);
    $fmt = fn ($t) => \App\Models\RestaurantHour::fmt($t);
    $mealTimes = [
        'lunch' => $todayHours && $todayHours->lunch_start ? $fmt($todayHours->lunch_start).' – '.$fmt($todayHours->lunch_end) : null,
        'dinner' => $todayHours && $todayHours->dinner_start ? $fmt($todayHours->dinner_start).' – '.$fmt($todayHours->dinner_end) : null,
    ];
    $pageUrl = route('restaurant.show', $restaurant->slug);
    $waText = urlencode("Check out {$restaurant->name} on ".setting('site_name', 'MyRestaurant').": {$pageUrl}");
@endphp

@section('content')
<div class="rt-page {{ $theme['mode'] === 'dark' ? 'dark' : '' }}" style="{{ $themeCss }}">
    {{-- Hero ------------------------------------------------------------ --}}
    @php
        $dishCount = $regularMenu->flatten()->count();
        $todayRange = $todayHours && ! $todayHours->is_closed && $todayHours->open_time ? $fmt($todayHours->open_time).' – '.$fmt($todayHours->close_time) : 'Closed today';
    @endphp
    <section class="rt-hero rt-hero-x {{ $theme['header_style'] }}">
        <div class="cover">
            @if ($profile->coverUrl())
                <img src="{{ $profile->coverUrl() }}" alt="{{ $restaurant->name }}">
            @else
                <div class="cover-art" aria-hidden="true">
                    <i class="fa-solid fa-utensils f1"></i><i class="fa-solid fa-pepper-hot f2"></i><i class="fa-solid fa-mug-hot f3"></i><i class="fa-solid fa-bowl-rice f4"></i><i class="fa-solid fa-leaf f5"></i>
                </div>
            @endif
            <div class="top-actions">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="glass-btn" aria-label="Back"><i class="fa-solid fa-arrow-left"></i></a>
                <div class="d-flex gap-2">
                    <button type="button" class="glass-btn {{ $isFavorite ? 'is-fav' : '' }}" data-favorite="{{ route('favorites.toggle', $restaurant->id) }}" data-login="{{ route('customer.login') }}" aria-label="Favorite">
                        <i class="{{ $isFavorite ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
                    </button>
                    <a href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener" class="glass-btn" data-share="{{ $pageUrl }}" data-title="{{ $restaurant->name }}" aria-label="Share"><i class="fa-solid fa-share-nodes"></i></a>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="hero-card">
                <div class="hero-top">
                    <div class="hero-id">
                        <div class="logo-wrap">
                            @if ($profile->logoUrl())<img src="{{ $profile->logoUrl() }}" class="rt-logo" alt="{{ $restaurant->name }} logo">@else<div class="rt-logo-ph">{{ mb_substr($restaurant->name, 0, 1) }}</div>@endif
                            <span class="live-dot {{ $openStatus['is_open'] ? 'on' : 'off' }}" title="{{ $openStatus['label'] }}"></span>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="open-pill {{ $openStatus['is_open'] ? 'open' : 'closed' }}"><span class="pulse"></span>{{ $openStatus['label'] }}</span>
                                <span class="small text-muted">{{ $openStatus['detail'] }}@if ($openStatus['reason']) · {{ $openStatus['reason'] }}@endif</span>
                            </div>
                            <h1 class="hero-title">{{ $restaurant->name }}</h1>
                            <div class="hero-meta">
                                @if ($restaurant->category)<span><i class="fa-solid fa-utensils"></i>{{ $restaurant->category->name }}</span>@endif
                                <span><i class="fa-solid fa-location-dot"></i>{{ $restaurant->city }}</span>
                                @if ($reviewCount)<a href="#reviews" class="rating-badge"><i class="fa-solid fa-star"></i>{{ number_format($avgRating, 1) }} <small>({{ $reviewCount }})</small></a>@endif
                            </div>
                        </div>
                    </div>
                    <div class="hero-actions">
                        @if ($profile->directionsUrl())
                            <a href="{{ $profile->directionsUrl() }}" target="_blank" rel="noopener" class="btn btn-rt"><i class="fa-solid fa-diamond-turn-right"></i> Directions</a>
                        @endif
                        @if ($profile->phone)<a href="tel:{{ $profile->phone }}" class="btn btn-soft"><i class="fa-solid fa-phone"></i> Call</a>@endif
                        <a href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-soft"><i class="fa-brands fa-whatsapp"></i> Share</a>
                    </div>
                </div>

                <div class="hero-stats">
                    <div class="stat"><span class="ic"><i class="fa-regular fa-clock"></i></span><div><small>Today</small><strong>{{ $todayRange }}</strong></div></div>
                    <div class="stat"><span class="ic"><i class="fa-solid fa-star"></i></span><div><small>Rating</small><strong>{{ $reviewCount ? number_format($avgRating, 1).' / 5' : 'New' }}</strong></div></div>
                    <div class="stat"><span class="ic"><i class="fa-solid fa-bowl-food"></i></span><div><small>On the menu</small><strong>{{ $dishCount }} {{ \Illuminate\Support\Str::plural('dish', $dishCount) }}</strong></div></div>
                    @if ($offers->count())
                        <a href="#offers" class="stat hot"><span class="ic"><i class="fa-solid fa-tag"></i></span><div><small>Offers</small><strong>{{ $offers->count() }} live</strong></div></a>
                    @else
                        <div class="stat"><span class="ic"><i class="fa-solid fa-calendar-day"></i></span><div><small>{{ $today->format('l') }}</small><strong>{{ $today->format('d M') }}</strong></div></div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Sticky section tabs --}}
    <nav class="rt-tabs rt-tabs-x">
        <div class="container">
            <div class="tabbar" id="rtTabs">
                <a href="#today" class="active"><i class="fa-solid fa-fire-flame-curved"></i>Today's Menu</a>
                <a href="#menu"><i class="fa-solid fa-book-open"></i>Menu</a>
                @if ($offers->count())<a href="#offers"><i class="fa-solid fa-tag"></i>Offers</a>@endif
                @if ($gallery->count())<a href="#photos"><i class="fa-regular fa-images"></i>Photos</a>@endif
                <a href="#info"><i class="fa-solid fa-circle-info"></i>Info</a>
                <a href="#reviews"><i class="fa-regular fa-star"></i>Reviews</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        @foreach ($announcements as $a)
            <div class="announce mt-3">
                <span class="ic"><i class="fa-solid fa-bullhorn"></i></span>
                <div class="min-w-0"><div class="fw-800">{{ $a->title }}</div><div class="small text-muted">{{ $a->body }}</div></div>
            </div>
        @endforeach

        {{-- Today's special menu --}}
        <section id="today" class="rt-section pt-2">
            <div class="sec-head">
                <div><span class="eyebrow"><i class="fa-solid fa-fire-flame-curved"></i> Fresh today</span><h2>Today's Menu</h2></div>
                <span class="date-pill"><i class="fa-regular fa-calendar"></i>{{ $today->format('l, d M') }}</span>
            </div>
            @if ($todayMenu->isEmpty())
                <div class="rt-card mt-3"><x-empty icon="fa-bowl-food" title="Today's menu isn't up yet" text="Check the regular menu below, or come back a little later." /></div>
            @else
                @foreach (\App\Models\DailyMenuItem::MEAL_TYPES as $key => $meta)
                    @continue(! isset($todayMenu[$key]))
                    <div class="meal-head">
                        <span class="ic"><i class="fa-solid {{ $meta['icon'] }}"></i></span>
                        <div><h3>{{ $meta['label'] }}</h3>@if (! empty($mealTimes[$key]))<div class="time"><i class="fa-regular fa-clock me-1"></i>{{ $mealTimes[$key] }}</div>@endif</div>
                        <span class="count">{{ $todayMenu[$key]->count() }} {{ \Illuminate\Support\Str::plural('item', $todayMenu[$key]->count()) }}</span>
                    </div>
                    <div class="row g-3">
                        @foreach ($todayMenu[$key] as $item)
                            <div class="col-md-6 col-xl-4"><x-food-card :item="$item" :daily="true" /></div>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </section>

        {{-- Regular price menu --}}
        <section id="menu" class="rt-section pt-2">
            <div class="sec-head"><div><span class="eyebrow"><i class="fa-solid fa-book-open"></i> Full menu</span><h2>Menu &amp; Prices</h2></div></div>
            @if ($regularMenu->isEmpty())
                <div class="rt-card"><x-empty icon="fa-book-open" title="Menu coming soon" /></div>
            @else
                <div class="chip-scroller mb-1">
                    @foreach ($regularMenu as $cat => $items)
                        <a href="#cat-{{ \Illuminate\Support\Str::slug($cat) }}" class="chip">{{ $cat }} <span class="text-muted small">{{ $items->count() }}</span></a>
                    @endforeach
                </div>
                @foreach ($regularMenu as $cat => $items)
                    <h3 class="h6 fw-800 mt-3 mb-2 rt-section" id="cat-{{ \Illuminate\Support\Str::slug($cat) }}">{{ $cat }}</h3>
                    <div class="row g-3">
                        @foreach ($items as $item)
                            <div class="col-md-6 col-xl-4"><x-food-card :item="$item" /></div>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </section>

        @if ($offers->count())
            <section id="offers" class="rt-section pt-2">
                <div class="sec-head"><div><span class="eyebrow"><i class="fa-solid fa-tag"></i> Save more</span><h2>Offers</h2></div></div>
                <div class="h-scroll">
                    @foreach ($offers as $o)
                        <div class="offer-card" style="border-radius:var(--rt-radius)">
                            @if ($o->imageUrl())<img class="bg" src="{{ $o->imageUrl() }}" alt="" loading="lazy">@endif
                            <span class="disc">{{ $o->discountLabel() }}</span>
                            <div class="fw-800">{{ $o->title }}</div>
                            @if ($o->description)<div class="small opacity-75">{{ \Illuminate\Support\Str::limit($o->description, 80) }}</div>@endif
                            <div class="small-xs opacity-75 mt-1">Valid {{ $o->start_date->format('d M') }} – {{ $o->end_date->format('d M Y') }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($gallery->count())
            <section id="photos" class="rt-section pt-2">
                <div class="sec-head"><div><span class="eyebrow"><i class="fa-regular fa-images"></i> Gallery</span><h2>Photos</h2></div></div>
                <div class="gallery-grid">
                    @foreach ($gallery as $g)
                        <a href="#" class="g-item" data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $g->imageUrl() }}" data-caption="{{ $g->caption }}">
                            <img src="{{ $g->imageUrl() }}" alt="{{ $g->caption ?: $restaurant->name.' photo' }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Info: hours, location, contact --}}
        <section id="info" class="rt-section pt-2">
            <div class="sec-head"><div><span class="eyebrow"><i class="fa-solid fa-circle-info"></i> Visit us</span><h2>Info</h2></div></div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="rt-card p-3 h-100">
                        <h3 class="h6 fw-800 mb-2"><i class="fa-regular fa-clock rt-primary me-2"></i>Opening hours</h3>
                        <table class="w-100 hours-table">
                            @foreach ($restaurant->hours as $h)
                                <tr class="{{ $h->day_of_week === $today->dayOfWeek ? 'today' : '' }}">
                                    <td>{{ $h->dayName() }}</td>
                                    <td class="text-end">
                                        @if ($h->is_closed || ! $h->open_time)<span class="text-danger">Closed</span>
                                        @else {{ $fmt($h->open_time) }} – {{ $fmt($h->close_time) }} @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                        @if ($mealTimes['lunch'] || $mealTimes['dinner'])
                            <div class="d-flex gap-3 mt-3 small">
                                @if ($mealTimes['lunch'])<div><i class="fa-solid fa-bowl-rice rt-primary me-1"></i>Lunch {{ $mealTimes['lunch'] }}</div>@endif
                                @if ($mealTimes['dinner'])<div><i class="fa-solid fa-utensils rt-primary me-1"></i>Dinner {{ $mealTimes['dinner'] }}</div>@endif
                            </div>
                        @endif
                        @php $upcoming = $restaurant->holidays->filter(fn ($h) => $h->holiday_date->gte($today->copy()->startOfDay()))->take(3); @endphp
                        @if ($upcoming->count())
                            <div class="small mt-3"><strong>Upcoming holidays:</strong>
                                @foreach ($upcoming as $h){{ $h->holiday_date->format('d M') }}@if ($h->reason) ({{ $h->reason }})@endif{{ ! $loop->last ? ', ' : '' }}@endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="rt-card p-3 h-100">
                        <h3 class="h6 fw-800 mb-2"><i class="fa-solid fa-location-dot rt-primary me-2"></i>Location & contact</h3>
                        <p class="small mb-2">{{ $restaurant->address }}, {{ $restaurant->city }}</p>
                        @if ($profile->mapEmbedUrl())
                            <iframe class="map-frame mb-2" src="{{ $profile->mapEmbedUrl() }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe>
                            <a href="{{ $profile->directionsUrl() }}" target="_blank" rel="noopener" class="btn btn-rt w-100 mb-2"><i class="fa-solid fa-diamond-turn-right"></i> Get Directions</a>
                        @endif
                        <div class="d-flex flex-wrap gap-2 small">
                            @if ($profile->phone)<a href="tel:{{ $profile->phone }}" class="chip"><i class="fa-solid fa-phone"></i>{{ $profile->phone }}</a>@endif
                            @if ($profile->email)<a href="mailto:{{ $profile->email }}" class="chip"><i class="fa-solid fa-envelope"></i>Email</a>@endif
                            @if ($profile->whatsapp_number)<a href="https://wa.me/{{ preg_replace('/\D/', '', $profile->whatsapp_number) }}" target="_blank" rel="noopener" class="chip"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a>@endif
                            @foreach (['instagram_url' => 'fa-instagram', 'facebook_url' => 'fa-facebook', 'twitter_url' => 'fa-x-twitter'] as $f => $icon)
                                @if ($profile->$f)<a href="{{ $profile->$f }}" target="_blank" rel="noopener nofollow" class="chip"><i class="fa-brands {{ $icon }}"></i></a>@endif
                            @endforeach
                            @if ($profile->website_url)<a href="{{ $profile->website_url }}" target="_blank" rel="noopener nofollow" class="chip"><i class="fa-solid fa-globe"></i>Website</a>@endif
                        </div>
                    </div>
                </div>
                @if ($profile->description)
                    <div class="col-12"><div class="rt-card p-3"><h3 class="h6 fw-800">About</h3><p class="small mb-0" style="white-space:pre-line">{{ $profile->description }}</p></div></div>
                @endif
            </div>
        </section>

        {{-- Reviews --}}
        <section id="reviews" class="rt-section pt-2">
            <div class="sec-head">
                <div><span class="eyebrow"><i class="fa-regular fa-star"></i> What guests say</span><h2>Reviews</h2></div>
                <button class="btn btn-rt btn-sm" data-bs-toggle="modal" data-bs-target="#reviewModal"><i class="fa-solid fa-pen"></i> Write a review</button>
            </div>
            <div class="rt-card p-3">
                <div class="d-flex align-items-center gap-3 pb-3">
                    <div class="rating-big">{{ $reviewCount ? number_format($avgRating, 1) : '–' }}</div>
                    <div><x-stars :rating="$avgRating" /><div class="small text-muted">{{ $reviewCount }} {{ \Illuminate\Support\Str::plural('review', $reviewCount) }}</div></div>
                </div>
                @forelse ($reviews as $rv)
                    <div class="review-item py-3">
                        <div class="d-flex justify-content-between gap-2">
                            <div class="d-flex gap-2 align-items-center">
                                <span class="avatar" style="width:34px;height:34px">{{ mb_strtoupper(mb_substr($rv->customer_name, 0, 1)) }}</span>
                                <div><div class="fw-700 small">{{ $rv->customer_name }}</div><x-stars :rating="$rv->rating" class="small-xs" /></div>
                            </div>
                            <span class="small-xs text-muted">{{ $rv->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="fw-700 mt-2">{{ $rv->title }}</div>
                        <p class="small mb-0 text-muted" style="white-space:pre-line">{{ $rv->body }}</p>
                        @if ($rv->imageUrl())<img src="{{ $rv->imageUrl() }}" alt="Review photo" class="mt-2 rounded-3" style="max-height:160px" loading="lazy">@endif
                    </div>
                @empty
                    <x-empty icon="fa-star" title="No reviews yet" text="Be the first to share your experience." />
                @endforelse
            </div>
        </section>
    </div>

    {{-- Review modal --}}
    <div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sheet">
            <form class="modal-content" method="POST" action="{{ route('reviews.store', $restaurant->slug) }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Rate {{ $restaurant->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    @if ($errors->any())<div class="alert alert-danger small py-2">{{ $errors->first() }}</div>@endif
                    <div class="text-center mb-3">
                        <div class="star-input">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked(old('rating', 5) == $i)><label for="star{{ $i }}" title="{{ $i }} stars"><i class="fa-solid fa-star"></i></label>
                            @endfor
                        </div>
                    </div>
                    <x-input name="customer_name" label="Your name" required maxlength="100" :value="auth('customer')->user()?->name" />
                    <x-input name="title" label="Title" required maxlength="150" placeholder="Sum up your visit" />
                    <x-input name="body" type="textarea" label="Your review" required minlength="10" maxlength="2000" rows="4" />
                    <div class="mb-2">
                        <label class="form-label">Photo <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control">
                    </div>
                    {{-- honeypot --}}
                    <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                </div>
                <div class="modal-footer"><button class="btn btn-rt w-100">Submit review</button></div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark">
                <img src="" alt="" class="w-100 rounded-4" id="photoModalImg">
                <div class="text-white small p-2" id="photoModalCaption"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    // Active tab follows scroll
    const $tabs = $('#rtTabs a');
    const sections = $tabs.map(function () { return $($(this).attr('href'))[0]; }).get();
    $(window).on('scroll', function () {
        const y = window.scrollY + 90;
        let current = sections[0];
        sections.forEach(s => { if (s && s.offsetTop <= y) current = s; });
        $tabs.removeClass('active').filter('[href="#' + current.id + '"]').addClass('active');
    });
    $('#photoModal').on('show.bs.modal', function (e) {
        const $t = $(e.relatedTarget);
        $('#photoModalImg').attr('src', $t.data('src'));
        $('#photoModalCaption').text($t.data('caption') || '');
    });
    @if ($errors->any())
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reviewModal')).show();
    @endif
});
</script>
@endpush
