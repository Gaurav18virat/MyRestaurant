<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Immutable payment row. Payments are never updated or deleted. */
class KhataPayment extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'restaurant_id', 'khata_account_id', 'khata_transaction_id', 'payment_date', 'amount', 'payment_method', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['payment_date' => \App\Casts\DateOnly::class, 'amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Khata payments are immutable.'));
        static::deleting(fn () => throw new \LogicException('Khata payments cannot be deleted.'));
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(KhataAccount::class, 'khata_account_id');
    }
}
