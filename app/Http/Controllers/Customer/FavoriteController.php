<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\OpeningHoursService;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function index(OpeningHoursService $hours)
    {
        $restaurants = Auth::guard('customer')->user()->favorites()->publiclyVisible()
            ->with(['profile', 'category', 'hours', 'holidays'])
            ->withAvg('approvedReviews as rating', 'rating')->withCount('approvedReviews as reviews_count')->get();

        return view('customer.favorites', [
            'restaurants' => $restaurants,
            'statuses' => $restaurants->mapWithKeys(fn ($r) => [$r->id => $hours->status($r)]),
        ]);
    }

    public function toggle(int $restaurant)
    {
        $restaurant = Restaurant::publiclyVisible()->findOrFail($restaurant);
        $result = Auth::guard('customer')->user()->favorites()->toggle($restaurant->id);
        $added = ! empty($result['attached']);

        return request()->expectsJson()
            ? response()->json(['favorite' => $added, 'message' => $added ? 'Added to favorites' : 'Removed from favorites'])
            : back()->with('success', $added ? 'Added to favorites.' : 'Removed from favorites.');
    }
}
