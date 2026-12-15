<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A credit purchase recorded in a khata account. */
class KhataTransaction extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['restaurant_id', 'khata_account_id', 'transaction_date', 'description', 'amount', 'created_by'];

    protected function casts(): array
    {
        return ['transaction_date' => \App\Casts\DateOnly::class, 'amount' => 'decimal:2'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(KhataAccount::class, 'khata_account_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(KhataPayment::class);
    }
}
