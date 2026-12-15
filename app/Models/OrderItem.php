<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'order_id', 'restaurant_id', 'menu_item_id', 'daily_menu_item_id', 'name', 'is_veg',
        'unit_price', 'quantity', 'line_total', 'round',
    ];

    protected function casts(): array
    {
        return [
            'is_veg' => 'boolean',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
