<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\DailyMenuItem;
use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Services\OpeningHoursService;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestaurantController extends Controller
{
    public function index(Request $request, OpeningHoursService $hours)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:new,rating,name'],
        ]);

        $restaurants = Restaurant::publiclyVisible()
            ->with(['profile', 'category', 'hours', 'holidays'])
            ->withAvg('approvedReviews as rating', 'rating')
            ->withCount('approvedReviews as reviews_count')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")
                ->orWhere('city', 'like', "%$s%")->orWhere('address', 'like', "%$s%")))
            ->when($request->city, fn ($q, $c) => $q->where('city', $c))
            ->when($request->category, fn ($q, $c) => $q->whereHas('category', fn ($cq) => $cq->where('slug', $c)))
            ->when($request->sort === 'rating', fn ($q) => $q->orderByDesc('rating'))
            ->when($request->sort === 'name', fn ($q) => $q->orderBy('name'))
            ->orderByDesc('is_featured')->latest('approved_at')
            ->paginate(12)->withQueryString();

        return view('public.restaurants', [
            'restaurants' => $restaurants,
            'statuses' => $restaurants->getCollection()->mapWithKeys(fn ($r) => [$r->id => $hours->status($r)]),
            'categories' => RestaurantCategory::active()->get(),
            'cities' => Restaurant::publiclyVisible()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function show(string $slug, OpeningHoursService $hours, ThemeService $themes)
    {
        // Pending, rejected, deactivated or deleted restaurants are simply "not found".
        $restaurant = Restaurant::publiclyVisible()->where('slug', $slug)
            ->with(['profile', 'category', 'hours', 'holidays', 'theme'])
            ->firstOrFail();

        $today = $restaurant->today();
        $settings = $themes->settingsFor($restaurant);

        $todayMenu = DailyMenuItem::forRestaurant($restaurant)->visibleOn($today)->orderBy('name')->get()->groupBy('meal_type');
        $regularMenu = $restaurant->menuItems()->with('category')->orderBy('sort_order')->orderBy('name')->get()
            ->groupBy(fn ($i) => $i->category?->name ?? 'Other');
        // Keep restaurant's own category ordering
        $order = $restaurant->menuCategories()->pluck('name')->push('Other')->flip();
        $regularMenu = $regularMenu->sortBy(fn ($items, $name) => $order[$name] ?? 999);

        $reviews = $restaurant->approvedReviews();

        $customer = Auth::guard('customer')->user();

        return view('public.restaurant', [
            'restaurant' => $restaurant,
            'profile' => $restaurant->profile,
            'theme' => $settings,
            'themeCss' => $themes->cssVariables($settings),
            'openStatus' => $hours->status($restaurant),
            'todayMenu' => $todayMenu,
            'regularMenu' => $regularMenu,
            'offers' => $restaurant->offers()->runningOn($today)->latest()->get(),
            'gallery' => $restaurant->gallery()->limit(18)->get(),
            'announcements' => $restaurant->announcements()->where('is_active', true)->latest()->limit(3)->get(),
            'reviews' => (clone $reviews)->latest()->limit(10)->get(),
            'avgRating' => round((float) (clone $reviews)->avg('rating'), 1),
            'reviewCount' => (clone $reviews)->count(),
            'isFavorite' => $customer ? $customer->favorites()->where('restaurants.id', $restaurant->id)->exists() : false,
            'today' => $restaurant->now(),
        ]);
    }
}
