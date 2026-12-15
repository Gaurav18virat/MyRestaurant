<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToRestaurant;

    public const STATUSES = [
        'new' => ['label' => 'New', 'color' => 'danger', 'icon' => 'fa-bell'],
        'preparing' => ['label' => 'Preparing', 'color' => 'warning', 'icon' => 'fa-fire-burner'],
        'served' => ['label' => 'Served', 'color' => 'info', 'icon' => 'fa-bell-concierge'],
        'completed' => ['label' => 'Completed', 'color' => 'success', 'icon' => 'fa-circle-check'],
        'cancelled' => ['label' => 'Cancelled', 'color' => 'secondary', 'icon' => 'fa-ban'],
    ];

    /** Statuses in which the customer may still add items and the kitchen still works on it. */
    public const OPEN = ['new', 'preparing', 'served'];

    public const PAYMENT_METHODS = ['cash' => 'Cash', 'digital' => 'UPI / Card', 'khata' => 'Khata (credit)'];

    protected $fillable = [
        'restaurant_id', 'restaurant_table_id', 'seat_number', 'guests', 'seats', 'order_date', 'daily_number', 'customer_name', 'device_key',
        'status', 'rounds', 'seen_rounds', 'total', 'note', 'payment_method', 'khata_account_id',
        'khata_transaction_id', 'earnings_record_id', 'cancel_reason', 'last_items_at', 'accepted_at',
        'served_at', 'completed_at', 'cancelled_at', 'handled_by',
    ];

    protected $hidden = ['device_key'];

    protected function casts(): array
    {
        return [
            'order_date' => \App\Casts\DateOnly::class,
            'total' => 'decimal:2',
            'last_items_at' => 'datetime',
            'accepted_at' => 'datetime',
            'served_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function restaurantTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('round')->orderBy('id');
    }

    public function khataAccount(): BelongsTo
    {
        return $this->belongsTo(KhataAccount::class);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN);
    }

    /** Orders the kitchen has not acknowledged yet (brand new, or new items added). */
    public function scopeNeedsAttention(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN)->whereColumn('rounds', '>', 'seen_rounds');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function needsAttention(): bool
    {
        return $this->isOpen() && $this->rounds > $this->seen_rounds;
    }

    public function number(): string
    {
        return '#'.$this->daily_number;
    }

    public function tableLabel(): string
    {
        if (! $this->restaurantTable) {
            return 'Counter';
        }

        return 'Table '.$this->restaurantTable->table_number.($this->seatLabel() ? ' · '.$this->seatLabel() : '');
    }

    /** Seat numbers this order holds on a public table (empty for family tables). */
    public function seatList(): array
    {
        if ($this->seats) {
            return array_values(array_filter(array_map('intval', explode(',', $this->seats))));
        }

        return $this->seat_number ? [(int) $this->seat_number] : [];
    }

    public function seatLabel(): ?string
    {
        $s = $this->seatList();

        return match (count($s)) {
            0 => null,
            1 => 'Seat '.$s[0],
            default => 'Seats '.implode(', ', $s),
        };
    }

    public function guestsLabel(): string
    {
        return $this->guests.' '.($this->guests == 1 ? 'person' : 'persons');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status]['color'] ?? 'secondary';
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
