<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhataAccount extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'restaurant_id', 'customer_id', 'customer_type', 'total_purchases', 'total_paid', 'balance', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_purchases' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(KhataTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(KhataPayment::class);
    }
}
