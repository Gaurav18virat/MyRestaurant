<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Today's special / date-scheduled menu item. */
class DailyMenuItem extends Model
{
    use BelongsToRestaurant, HasImage, SoftDeletes;

    public const MEAL_TYPES = [
        'breakfast' => ['label' => 'Breakfast', 'icon' => 'fa-mug-saucer'],
        'lunch' => ['label' => 'Lunch', 'icon' => 'fa-bowl-rice'],
        'dinner' => ['label' => 'Dinner', 'icon' => 'fa-utensils'],
        'snacks' => ['label' => 'Snacks', 'icon' => 'fa-cookie-bite'],
        'beverages' => ['label' => 'Beverages', 'icon' => 'fa-mug-hot'],
    ];

    protected $fillable = [
        'restaurant_id', 'name', 'description', 'image_path', 'price', 'meal_type',
        'menu_date', 'is_veg', 'is_available', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'menu_date' => \App\Casts\DateOnly::class,
            'is_veg' => 'boolean',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeVisibleOn(Builder $q, string $date): Builder
    {
        return $q->whereDate('menu_date', $date)->where('is_active', true);
    }

    public function mealLabel(): string
    {
        return self::MEAL_TYPES[$this->meal_type]['label'] ?? ucfirst($this->meal_type);
    }
}
