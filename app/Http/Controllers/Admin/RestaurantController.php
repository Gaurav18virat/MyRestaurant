<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Services\AuditLogger;
use App\Services\OpeningHoursService;
use App\Services\RestaurantRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->status;
        $restaurants = Restaurant::with('owner', 'category', 'profile')
            ->withAvg('approvedReviews as rating', 'rating')
            ->when($status === 'deactivated', fn ($q) => $q->where('status', 'approved')->where('is_active', false))
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->when($status === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('city', 'like', "%$s%")
                ->orWhereHas('owner', fn ($o) => $o->where('email', 'like', "%$s%")->orWhere('name', 'like', "%$s%"))))
            ->when($request->category, fn ($q, $c) => $q->where('restaurant_category_id', $c))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.restaurants.index', [
            'restaurants' => $restaurants,
            'categories' => RestaurantCategory::orderBy('name')->get(),
            'counts' => [
                'all' => Restaurant::count(),
                'pending' => Restaurant::where('status', 'pending')->count(),
                'approved' => Restaurant::where('status', 'approved')->count(),
                'rejected' => Restaurant::where('status', 'rejected')->count(),
                'deactivated' => Restaurant::where('status', 'approved')->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(Restaurant $restaurant, OpeningHoursService $hours)
    {
        $restaurant->load('owner', 'category', 'profile', 'hours', 'holidays');
        $restaurant->loadCount(['menuItems', 'dailyMenuItems', 'tables', 'reviews', 'khataAccounts', 'offers']);

        return view('admin.restaurants.show', [
            'restaurant' => $restaurant,
            'openStatus' => $hours->status($restaurant),
            'avgRating' => round((float) $restaurant->approvedReviews()->avg('rating'), 1),
        ]);
    }

    public function edit(Restaurant $restaurant)
    {
        return view('admin.restaurants.edit', [
            'restaurant' => $restaurant->load('owner', 'profile'),
            'categories' => RestaurantCategory::orderBy('name')->get(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'restaurant_category_id' => ['nullable', Rule::exists('restaurant_categories', 'id')],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'owner_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'email', Rule::unique('users', 'email')->ignore($restaurant->user_id)],
        ]);

        $old = $restaurant->only(['name', 'city', 'address']);
        DB::transaction(function () use ($restaurant, $data, $request) {
            if ($data['name'] !== $restaurant->name) {
                $restaurant->slug = Restaurant::uniqueSlug($data['name'], $restaurant->id);
            }
            $restaurant->fill(collect($data)->only(['name', 'restaurant_category_id', 'address', 'city', 'timezone'])->all());
            $restaurant->is_featured = $request->boolean('is_featured');
            $restaurant->save();
            $restaurant->profile()->updateOrCreate(['restaurant_id' => $restaurant->id], collect($data)->only(['description', 'phone', 'latitude', 'longitude'])->all());
            $restaurant->owner->update(['name' => $data['owner_name'], 'email' => strtolower($data['owner_email'])]);
        });
        AuditLogger::log('admin.restaurant_updated', $restaurant, $old, $restaurant->only(['name', 'city', 'address']));

        return redirect()->route('admin.restaurants.show', $restaurant)->with('success', 'Restaurant updated.');
    }

    public function status(Request $request, Restaurant $restaurant, RestaurantRegistrationService $service)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'activate', 'deactivate', 'feature'])],
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:500'],
        ], ['reason.required_if' => 'Please give a reason for rejection.']);

        $service->changeStatus($restaurant, $data['action'], $request->user(), $data['reason'] ?? null);

        $messages = [
            'approve' => 'approved and is now live', 'reject' => 'rejected', 'activate' => 'activated',
            'deactivate' => 'deactivated and hidden from the public site',
            'feature' => $restaurant->is_featured ? 'marked as featured' : 'removed from featured',
        ];

        return back()->with('success', $restaurant->name.' '.$messages[$data['action']].'.');
    }

    public function destroy(Restaurant $restaurant)
    {
        DB::transaction(function () use ($restaurant) {
            AuditLogger::log('admin.restaurant_deleted', $restaurant, $restaurant->only(['name', 'city', 'status']));
            $restaurant->update(['is_active' => false]);
            $restaurant->delete(); // soft delete: data kept for backup / audit
            $restaurant->owner?->update(['is_active' => false]);
        });

        return redirect()->route('admin.restaurants.index')->with('success', 'Restaurant deleted.');
    }
}
