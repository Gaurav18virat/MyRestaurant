<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableReservation extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'restaurant_id', 'restaurant_table_id', 'customer_id', 'customer_name', 'source', 'status',
        'reserved_at', 'occupied_at', 'released_at', 'released_by', 'ip_address',
    ];

    protected $hidden = ['ip_address'];

    protected function casts(): array
    {
        return ['reserved_at' => 'datetime', 'occupied_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id')->withTrashed();
    }
}
