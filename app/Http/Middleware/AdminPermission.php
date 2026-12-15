<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Usage: admin.can:manage_restaurants — super admins pass every check. */
class AdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::guard('admin')->user();
        abort_unless($user && $user->hasPermission($permission), 403, 'You do not have permission to access this section.');

        return $next($request);
    }
}
