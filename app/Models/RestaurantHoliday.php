<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class RestaurantHoliday extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['restaurant_id', 'holiday_date', 'reason'];

    protected function casts(): array
    {
        return ['holiday_date' => \App\Casts\DateOnly::class];
    }
}
