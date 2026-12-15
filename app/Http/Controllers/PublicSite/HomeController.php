<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\DailyMenuItem;
use App\Models\GalleryImage;
use App\Models\Offer;
use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Services\OpeningHoursService;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index(OpeningHoursService $hours)
    {
        $base = fn () => Restaurant::publiclyVisible()->with(['profile', 'category', 'hours', 'holidays'])
            ->withAvg('approvedReviews as rating', 'rating')->withCount('approvedReviews as reviews_count');

        $featured = $base()->where('is_featured', true)->latest('approved_at')->limit(8)->get();
        $recent = $base()->latest('approved_at')->limit(8)->get();

        $statuses = $featured->concat($recent)->unique('id')->mapWithKeys(fn ($r) => [$r->id => $hours->status($r)]);

        return view('public.home', [
            'categories' => RestaurantCategory::active()->withCount(['restaurants' => fn ($q) => $q->publiclyVisible()])->get(),
            'featured' => $featured,
            'recent' => $recent,
            'statuses' => $statuses,
            'updates' => $this->feed(6),
            'cities' => Restaurant::publiclyVisible()->distinct()->orderBy('city')->limit(20)->pluck('city'),
        ]);
    }

    public function updates()
    {
        return view('public.updates', ['updates' => $this->feed(40)]);
    }

    public function scan()
    {
        return view('public.scan');
    }

    /**
     * "New Updates" feed — new photos, offers, announcements and today's menu items
     * from publicly visible restaurants only.
     */
    private function feed(int $limit): Collection
    {
        $visible = Restaurant::publiclyVisible()->select('id');
        $since = now()->subDays(30);
        $with = ['restaurant:id,name,slug,city', 'restaurant.profile:id,restaurant_id,logo_path'];

        $offers = Offer::with($with)->whereIn('restaurant_id', $visible)->runningOn(now()->toDateString())->latest()->limit($limit)->get()
            ->map(fn ($o) => ['type' => 'offer', 'at' => $o->created_at, 'model' => $o]);
        $photos = GalleryImage::with($with)->whereIn('restaurant_id', $visible)->where('created_at', '>=', $since)->latest()->limit($limit)->get()
            ->map(fn ($p) => ['type' => 'photo', 'at' => $p->created_at, 'model' => $p]);
        $news = Announcement::with($with)->whereIn('restaurant_id', $visible)->where('is_active', true)->where('created_at', '>=', $since)->latest()->limit($limit)->get()
            ->map(fn ($a) => ['type' => 'announcement', 'at' => $a->created_at, 'model' => $a]);
        $menu = DailyMenuItem::with($with)->whereIn('restaurant_id', $visible)->where('is_active', true)
            ->whereDate('menu_date', now()->toDateString())->latest()->limit($limit)->get()
            ->map(fn ($m) => ['type' => 'menu', 'at' => $m->created_at, 'model' => $m]);

        return $offers->concat($photos)->concat($news)->concat($menu)->sortByDesc('at')->take($limit)->values();
    }
}
