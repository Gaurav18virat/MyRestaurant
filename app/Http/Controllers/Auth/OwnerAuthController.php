<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestaurantRegistrationRequest;
use App\Models\RestaurantCategory;
use App\Models\User;
use App\Services\RestaurantRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OwnerAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.owner-login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['role'] = User::ROLE_OWNER;

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        if (! Auth::guard('web')->user()->is_active) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => 'Your account has been deactivated. Please contact support.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('owner.dashboard'));
    }

    public function showRegister()
    {
        abort_unless(setting('allow_registrations', '1') === '1', 403, 'New registrations are currently closed.');

        return view('auth.owner-register', [
            'categories' => RestaurantCategory::active()->get(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function register(RestaurantRegistrationRequest $request, RestaurantRegistrationService $service)
    {
        abort_unless(setting('allow_registrations', '1') === '1', 403);

        $restaurant = $service->register($request->validated());

        Auth::guard('web')->login($restaurant->owner);
        $request->session()->regenerate();

        return redirect()->route('owner.dashboard')
            ->with('success', 'Registration received! Your restaurant is pending admin approval.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->forget('finance_unlocked_at');
        $request->session()->regenerateToken();

        return redirect()->route('owner.login')->with('success', 'You have been logged out.');
    }
}
