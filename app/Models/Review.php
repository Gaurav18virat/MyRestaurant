<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Review extends Model
{
    use BelongsToRestaurant, HasImage, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $imageColumn = 'photo_path';

    protected $fillable = [
        'restaurant_id', 'customer_id', 'customer_name', 'rating', 'title', 'body',
        'photo_path', 'status', 'ip_address', 'fingerprint',
    ];

    protected $hidden = ['ip_address', 'fingerprint'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
