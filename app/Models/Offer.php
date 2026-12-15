<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Offer extends Model
{
    use BelongsToRestaurant, HasImage, SoftDeletes;

    protected $fillable = [
        'restaurant_id', 'title', 'description', 'discount_type', 'discount_value',
        'start_date', 'end_date', 'image_path', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => \App\Casts\DateOnly::class,
            'end_date' => \App\Casts\DateOnly::class,
            'discount_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeRunningOn(Builder $q, string $date): Builder
    {
        return $q->where('is_active', true)->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percentage'
            ? rtrim(rtrim(number_format((float) $this->discount_value, 2), '0'), '.').'% OFF'
            : money($this->discount_value).' OFF';
    }
}
