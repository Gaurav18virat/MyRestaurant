<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\KhataAccount;
use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Models\RestaurantTable;
use App\Models\Review;
use App\Models\TableReservation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => $this->stats(),
            'pending' => Restaurant::with('owner', 'category')->where('status', 'pending')->latest()->limit(6)->get(),
            'recentReviews' => Review::with('restaurant')->where('status', 'pending')->latest()->limit(5)->get(),
            'growth' => $this->monthlyGrowth(),
            'notifications' => request()->user()->unreadNotifications()->limit(5)->get(),
        ]);
    }

    public function statistics()
    {
        return view('admin.statistics', [
            'stats' => $this->stats(),
            'growth' => $this->monthlyGrowth(12),
            'byCategory' => RestaurantCategory::withCount(['restaurants' => fn ($q) => $q->publiclyVisible()])->orderByDesc('restaurants_count')->get(),
            'byCity' => Restaurant::publiclyVisible()->selectRaw('city, COUNT(*) c')->groupBy('city')->orderByDesc('c')->limit(10)->get(),
            'topRated' => Restaurant::publiclyVisible()->withAvg('approvedReviews as rating', 'rating')
                ->withCount('approvedReviews as reviews_count')->having('reviews_count', '>', 0)->orderByDesc('rating')->limit(10)->get(),
        ]);
    }

    public function notifications()
    {
        return view('admin.notifications', ['notifications' => request()->user()->notifications()->paginate(20)]);
    }

    public function markRead()
    {
        request()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function account()
    {
        return view('admin.account');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $request->user()->update(['password' => Hash::make($request->password)]);
        AuditLogger::log('account.password_changed', $request->user());

        return back()->with('success', 'Password changed.');
    }

    private function stats(): array
    {
        return [
            'restaurants' => Restaurant::count(),
            'approved' => Restaurant::where('status', 'approved')->count(),
            'live' => Restaurant::publiclyVisible()->count(),
            'pending' => Restaurant::where('status', 'pending')->count(),
            'rejected' => Restaurant::where('status', 'rejected')->count(),
            'inactive' => Restaurant::where('status', 'approved')->where('is_active', false)->count(),
            'owners' => User::where('role', 'owner')->count(),
            'customers' => Customer::count(),
            'khata_accounts' => KhataAccount::count(),
            'reviews' => Review::count(),
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'tables' => RestaurantTable::count(),
            'reservations_today' => TableReservation::whereDate('reserved_at', today())->count(),
        ];
    }

    private function monthlyGrowth(int $months = 6): array
    {
        $labels = $restaurants = $customers = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = Carbon::now()->startOfMonth()->subMonths($i);
            $labels[] = $m->format('M y');
            $range = [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()];
            $restaurants[] = Restaurant::whereBetween('created_at', $range)->count();
            $customers[] = Customer::whereBetween('created_at', $range)->count();
        }

        return compact('labels', 'restaurants', 'customers');
    }
}
