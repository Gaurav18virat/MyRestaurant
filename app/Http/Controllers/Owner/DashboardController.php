<?php

namespace App\Http\Controllers\Owner;

use App\Models\DailyMenuItem;
use App\Models\KhataAccount;
use App\Models\LoginActivity;
use App\Models\Review;
use App\Models\RestaurantTable;
use App\Models\TableReservation;
use App\Services\OpeningHoursService;

class DashboardController extends OwnerController
{
    public function index(OpeningHoursService $hours)
    {
        $restaurant = $this->restaurant()->load(['profile', 'category', 'hours', 'holidays']);
        $today = $restaurant->today();

        $stats = [
            'today_items' => DailyMenuItem::forRestaurant($restaurant)->whereDate('menu_date', $today)->count(),
            'menu_items' => $restaurant->menuItems()->count(),
            'tables' => RestaurantTable::forRestaurant($restaurant)->count(),
            'tables_busy' => RestaurantTable::forRestaurant($restaurant)->where('status', '!=', 'available')->count(),
            'khata_customers' => KhataAccount::forRestaurant($restaurant)->count(),
            'outstanding' => (float) KhataAccount::forRestaurant($restaurant)->sum('balance'),
            'avg_rating' => round((float) Review::forRestaurant($restaurant)->where('status', 'approved')->avg('rating'), 1),
            'reviews' => Review::forRestaurant($restaurant)->where('status', 'approved')->count(),
            'reservations_today' => TableReservation::forRestaurant($restaurant)->whereDate('reserved_at', today())->count(),
        ];

        return view('owner.dashboard', [
            'restaurant' => $restaurant,
            'stats' => $stats,
            'openStatus' => $hours->status($restaurant),
            'tables' => RestaurantTable::forRestaurant($restaurant)->with('activeReservation')->orderByRaw('CAST(table_number AS UNSIGNED), table_number')->limit(12)->get(),
            'recentReviews' => Review::forRestaurant($restaurant)->latest()->limit(4)->get(),
            'notifications' => request()->user()->unreadNotifications()->limit(5)->get(),
        ]);
    }

    public function notifications()
    {
        $user = request()->user();
        $notifications = $user->notifications()->paginate(20);
        $user->unreadNotifications->markAsRead();

        return view('owner.notifications', compact('notifications'));
    }

    public function activity()
    {
        return view('owner.activity', [
            'logins' => LoginActivity::where('user_id', request()->user()->id)->latest('created_at')->paginate(25),
        ]);
    }
}
