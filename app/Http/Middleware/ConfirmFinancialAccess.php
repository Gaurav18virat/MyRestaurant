<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extra lock on Earnings & Reports: the owner must re-enter their password,
 * and the unlock expires after a short window (FINANCE_CONFIRM_MINUTES).
 */
class ConfirmFinancialAccess
{
    public const SESSION_KEY = 'finance_unlocked_at';

    public function handle(Request $request, Closure $next): Response
    {
        $unlockedAt = (int) $request->session()->get(self::SESSION_KEY, 0);
        $ttl = config('myrestaurant.finance_confirm_minutes', 15) * 60;

        if (! $unlockedAt || (time() - $unlockedAt) > $ttl) {
            $request->session()->forget(self::SESSION_KEY);
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Password confirmation required.'], 423);
            }
            $request->session()->put('url.finance_intended', $request->fullUrl());

            return redirect()->route('owner.finance.confirm');
        }

        $response = $next($request);
        // Never let financial pages be cached by the browser or proxies.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
