<?php

namespace App\Models\Concerns;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marks a model as tenant-owned. The EnsureRestaurantOwnership middleware
 * uses this marker to reject any route-bound record of another restaurant.
 */
trait BelongsToRestaurant
{
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function scopeForRestaurant(Builder $query, Restaurant|int $restaurant): Builder
    {
        return $query->where($this->getTable().'.restaurant_id', $restaurant instanceof Restaurant ? $restaurant->id : $restaurant);
    }

    public function belongsToRestaurant(Restaurant|int $restaurant): bool
    {
        return (int) $this->restaurant_id === (int) ($restaurant instanceof Restaurant ? $restaurant->id : $restaurant);
    }
}
