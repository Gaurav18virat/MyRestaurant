<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Regular / permanent price menu item. */
class MenuItem extends Model
{
    use BelongsToRestaurant, HasImage, SoftDeletes;

    protected $fillable = [
        'restaurant_id', 'menu_category_id', 'name', 'description', 'image_path',
        'regular_price', 'special_price', 'is_veg', 'is_available', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'special_price' => 'decimal:2',
            'is_veg' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function hasSpecialPrice(): bool
    {
        return $this->special_price !== null && (float) $this->special_price < (float) $this->regular_price;
    }
}
