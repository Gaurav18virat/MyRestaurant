<?php

namespace App\Http\Middleware;

use App\Models\Concerns\BelongsToRestaurant;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant isolation guard for the owner portal.
 * Any route-bound model that belongs to a restaurant must belong to the
 * logged-in owner's restaurant; otherwise we answer 404 (not 403) so record
 * IDs of other restaurants cannot even be confirmed to exist.
 */
class EnsureRestaurantOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $restaurant = $request->user()?->restaurant;
        abort_unless($restaurant, 404);

        foreach ($request->route()?->parameters() ?? [] as $param) {
            if ($param instanceof Model && in_array(BelongsToRestaurant::class, class_uses_recursive($param), true)) {
                abort_unless((int) $param->restaurant_id === (int) $restaurant->id, 404);
            }
        }

        $request->attributes->set('restaurant', $restaurant);

        return $next($request);
    }
}
