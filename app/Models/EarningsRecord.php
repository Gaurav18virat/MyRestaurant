<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

/**
 * direct_sale   — walk-in sale paid immediately (cash/digital, received)
 * khata_sale    — sale on credit (method "credit", NOT received)
 * khata_payment — money collected against khata (cash/digital, received)
 */
class EarningsRecord extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'restaurant_id', 'entry_type', 'payment_method', 'is_received', 'amount', 'record_date',
        'description', 'khata_transaction_id', 'khata_payment_id', 'created_by',
    ];

    protected function casts(): array
    {
        return ['record_date' => \App\Casts\DateOnly::class, 'amount' => 'decimal:2', 'is_received' => 'boolean'];
    }

    public function typeLabel(): string
    {
        return match ($this->entry_type) {
            'direct_sale' => 'Sale',
            'khata_sale' => 'Khata credit sale',
            'khata_payment' => 'Khata payment',
            default => $this->entry_type,
        };
    }
}
