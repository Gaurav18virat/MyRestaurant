<?php

namespace App\Providers;

use App\Models\LoginActivity;
use App\Models\User;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Swap this binding for a real SMS gateway implementation in production.
        $this->app->bind(SmsSender::class, fn () => match (config('myrestaurant.sms.driver')) {
            default => new LogSmsSender(),
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->rateLimits();
        $this->loginActivityTracking();
        $this->localStorageUrl();
    }

    /**
     * Local dev: serve uploaded files from whatever host the page was opened on
     * (localhost, LAN IP, phone), so images don't break when the Wi-Fi IP changes
     * and APP_URL goes stale. Production keeps the fixed APP_URL-based URL.
     */
    private function localStorageUrl(): void
    {
        if ($this->app->isLocal() && ! $this->app->runningInConsole()) {
            $request = $this->app['request'];
            config(['filesystems.disks.public.url' => $request->getSchemeAndHttpHost().$request->getBasePath().'/storage']);
        }
    }

    private function rateLimits(): void
    {
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('reviews', fn (Request $r) => [
            Limit::perHour(3)->by('review|'.$r->ip()),
            Limit::perDay(10)->by('review-day|'.$r->ip()),
        ]);
        RateLimiter::for('qr', fn (Request $r) => Limit::perMinute(10)->by('qr|'.$r->ip()));
        RateLimiter::for('qr-order', fn (Request $r) => [
            Limit::perMinute(6)->by('qro|'.$r->ip()),
            Limit::perMinute(10)->by('qrt|'.$r->route('token')),
        ]);
        RateLimiter::for('otp-send', fn (Request $r) => [
            Limit::perMinutes(10, 3)->by('otp|'.normalize_mobile($r->input('mobile'))),
            Limit::perHour(10)->by('otp-ip|'.$r->ip()),
        ]);
        RateLimiter::for('otp-verify', fn (Request $r) => Limit::perMinutes(10, 10)->by('otpv|'.$r->ip()));
        RateLimiter::for('finance', fn (Request $r) => Limit::perMinutes(10, 5)->by('fin|'.($r->user()?->id ?: $r->ip())));
    }

    private function loginActivityTracking(): void
    {
        Event::listen(function (Login $e) {
            if ($e->user instanceof User) {
                LoginActivity::record('login', $e->user, guard: $e->guard);
                $e->user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->saveQuietly();
            }
        });
        Event::listen(function (Logout $e) {
            if ($e->user instanceof User) {
                LoginActivity::record('logout', $e->user, guard: $e->guard);
            }
        });
        Event::listen(function (Failed $e) {
            if (in_array($e->guard, ['web', 'admin'], true)) {
                LoginActivity::record('failed', $e->user instanceof User ? $e->user : null, $e->credentials['email'] ?? null, $e->guard);
            }
        });
    }
}
