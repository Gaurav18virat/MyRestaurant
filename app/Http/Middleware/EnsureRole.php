<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: role:owner (guard "web") or role:admin (guard "admin").
 * Also logs out deactivated / deleted accounts immediately.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $guard = in_array($role, ['admin', 'super_admin'], true) ? 'admin' : 'web';
        $user = Auth::guard($guard)->user();

        $allowed = $user && $user->is_active && match ($role) {
            'admin' => $user->isAdmin(),
            'super_admin' => $user->isSuperAdmin(),
            'owner' => $user->isOwner(),
            default => false,
        };

        if (! $allowed) {
            if ($user && ! $user->is_active) {
                Auth::guard($guard)->logout();

                return redirect()->route($guard === 'admin' ? 'admin.login' : 'owner.login')
                    ->withErrors(['email' => 'Your account has been deactivated.']);
            }
            abort(403);
        }

        return $next($request);
    }
}
