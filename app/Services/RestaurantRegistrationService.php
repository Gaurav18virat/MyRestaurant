<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantHour;
use App\Models\User;
use App\Notifications\NewRestaurantRegistered;
use App\Notifications\RestaurantStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class RestaurantRegistrationService
{
    public function __construct(private ThemeService $themes)
    {
    }

    public function register(array $data): Restaurant
    {
        $restaurant = DB::transaction(function () use ($data) {
            $owner = User::create([
                'name' => $data['owner_name'],
                'email' => strtolower($data['email']),
                'mobile' => normalize_mobile($data['mobile']),
                'password' => $data['password'],
                'role' => User::ROLE_OWNER,
            ]);

            $restaurant = Restaurant::create([
                'user_id' => $owner->id,
                'restaurant_category_id' => $data['restaurant_category_id'] ?? null,
                'name' => $data['restaurant_name'],
                'address' => $data['address'],
                'city' => $data['city'],
                'timezone' => $data['timezone'] ?? config('app.timezone'),
                'status' => Restaurant::STATUS_PENDING,
            ]);

            $this->bootstrapRestaurant($restaurant, $owner);

            return $restaurant;
        });

        $admins = User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->where('is_active', true)->get()
            ->filter(fn (User $u) => $u->hasPermission('manage_restaurants'));
        Notification::send($admins, new NewRestaurantRegistered($restaurant));

        return $restaurant;
    }

    /** Creates profile, a default weekly schedule and the platform default theme. */
    public function bootstrapRestaurant(Restaurant $restaurant, User $owner): void
    {
        $restaurant->profile()->create(['email' => $owner->email, 'phone' => $owner->mobile, 'is_open' => true]);

        foreach (range(0, 6) as $day) {
            RestaurantHour::create([
                'restaurant_id' => $restaurant->id,
                'day_of_week' => $day,
                'is_closed' => false,
                'open_time' => '10:00',
                'close_time' => '23:00',
                'lunch_start' => '12:00',
                'lunch_end' => '15:30',
                'dinner_start' => '19:00',
                'dinner_end' => '23:00',
            ]);
        }

        $restaurant->theme()->create($this->themes->platformDefault());
    }

    public function changeStatus(Restaurant $restaurant, string $action, User $admin, ?string $reason = null): Restaurant
    {
        $old = ['status' => $restaurant->status, 'is_active' => $restaurant->is_active];

        match ($action) {
            'approve' => $restaurant->update([
                'status' => Restaurant::STATUS_APPROVED, 'is_active' => true, 'approved_at' => now(),
                'approved_by' => $admin->id, 'rejection_reason' => null,
            ]),
            'reject' => $restaurant->update(['status' => Restaurant::STATUS_REJECTED, 'rejection_reason' => $reason]),
            'activate' => $restaurant->update(['is_active' => true]),
            'deactivate' => $restaurant->update(['is_active' => false]),
            'feature' => $restaurant->update(['is_featured' => ! $restaurant->is_featured]),
        };

        AuditLogger::log('restaurant.'.$action, $restaurant, $old,
            ['status' => $restaurant->status, 'is_active' => $restaurant->is_active, 'reason' => $reason]);

        if (in_array($action, ['approve', 'reject', 'activate', 'deactivate'], true) && $restaurant->owner) {
            $restaurant->owner->notify(new RestaurantStatusChanged($restaurant, $action, $reason));
        }

        return $restaurant;
    }
}
