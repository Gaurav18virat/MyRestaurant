<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || ! $customer->is_active) {
            Auth::guard('customer')->logout();

            return redirect()->route('customer.login')->with('error', 'Please verify your mobile number to continue.');
        }

        return $next($request);
    }
}
