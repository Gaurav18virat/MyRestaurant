<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class RestaurantHour extends Model
{
    use BelongsToRestaurant;

    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $fillable = [
        'restaurant_id', 'day_of_week', 'is_closed', 'open_time', 'close_time',
        'lunch_start', 'lunch_end', 'dinner_start', 'dinner_end',
    ];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean', 'day_of_week' => 'integer'];
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week] ?? '';
    }

    public static function fmt(?string $time): ?string
    {
        return $time ? date('g:i A', strtotime($time)) : null;
    }
}
