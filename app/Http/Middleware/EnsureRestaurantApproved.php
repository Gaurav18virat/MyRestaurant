<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pending / rejected / deactivated restaurants can only see their dashboard and profile. */
class EnsureRestaurantApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->user()?->restaurant;

        if (! $restaurant || ! $restaurant->isOperational()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your restaurant is not active yet.'], 403);
            }

            return redirect()->route('owner.dashboard')
                ->with('error', 'This feature is available once your restaurant is approved and active.');
        }

        return $next($request);
    }
}
