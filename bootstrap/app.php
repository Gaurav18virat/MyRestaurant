<?php

use App\Http\Middleware\AdminPermission;
use App\Http\Middleware\ConfirmFinancialAccess;
use App\Http\Middleware\EnsureCustomerActive;
use App\Http\Middleware\EnsureRestaurantApproved;
use App\Http\Middleware\EnsureRestaurantOwnership;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'admin.can' => AdminPermission::class,
            'restaurant.approved' => EnsureRestaurantApproved::class,
            'restaurant.owns' => EnsureRestaurantOwnership::class,
            'finance.confirm' => ConfirmFinancialAccess::class,
            'customer.active' => EnsureCustomerActive::class,
        ]);

        // Each portal sends guests to its own login page.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }
            if ($request->is('my-khata', 'my-khata/*', 'favorites', 'favorites/*')) {
                return route('customer.login');
            }

            return route('owner.login');
        });

        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.dashboard');
            }
            if ($request->is('khata/*', 'my-khata*')) {
                return route('customer.khata');
            }

            return route('owner.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
