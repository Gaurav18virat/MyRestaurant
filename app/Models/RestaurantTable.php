<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RestaurantTable extends Model
{
    use BelongsToRestaurant, SoftDeletes;

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_OCCUPIED = 'occupied';

    public const TYPES = ['standard', 'family', 'booth', 'outdoor', 'vip', 'bar'];

    /** family = whole table for one group; shared = public table, booked seat by seat. */
    public const SEATING = [
        'family' => ['label' => 'Family / Private', 'short' => 'Family', 'hint' => 'Whole table for one group. Freed when their bill is completed.', 'icon' => 'fa-people-roof'],
        'shared' => ['label' => 'Public / Shared', 'short' => 'Public', 'hint' => 'Each person books one seat with their own bill. A seat is freed when that person pays.', 'icon' => 'fa-users'],
    ];

    protected $fillable = [
        'restaurant_id', 'table_number', 'name', 'capacity', 'table_type', 'seating', 'qr_token', 'qr_generated_at', 'status',
    ];

    protected $attributes = ['seating' => 'family'];

    protected $hidden = ['qr_token'];

    protected function casts(): array
    {
        return ['qr_generated_at' => 'datetime', 'capacity' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (RestaurantTable $table) {
            $table->qr_token = $table->qr_token ?: static::newToken();
            $table->qr_generated_at = $table->qr_generated_at ?: now();
        });
    }

    /** 48 random URL-safe characters (~285 bits) — not guessable or enumerable. */
    public static function newToken(): string
    {
        do {
            $token = Str::random(48);
        } while (static::withTrashed()->where('qr_token', $token)->exists());

        return $token;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(TableReservation::class);
    }

    public function activeReservation(): HasOne
    {
        return $this->hasOne(TableReservation::class)->whereIn('status', ['reserved', 'occupied'])->latestOfMany('reserved_at');
    }

    /**
     * Printed QR codes must always point to the public address (APP_URL),
     * not to whatever host the owner happened to open the admin page from
     * (e.g. "localhost", which a phone cannot reach).
     */
    public function qrUrl(): string
    {
        $root = rtrim((string) config('app.url'), '/');

        return $root !== '' ? $root.'/t/'.$this->qr_token : route('qr.table', $this->qr_token);
    }

    public function isShared(): bool
    {
        return $this->seating === 'shared';
    }

    public function seatingLabel(): string
    {
        return self::SEATING[$this->seating]['short'] ?? ucfirst((string) $this->seating);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function openOrders(): HasMany
    {
        return $this->hasMany(Order::class)->whereIn('status', Order::OPEN);
    }

    /** Seats in use on a shared table = persons of all open orders (a group of 2 takes 2 seats). */
    public function seatsTaken(): int
    {
        $orders = $this->relationLoaded('openOrders') ? $this->openOrders : $this->openOrders()->get(['id', 'guests', 'seats', 'seat_number']);

        return (int) $orders->sum(fn (Order $o) => max(1, count($o->seatList()), (int) $o->guests));
    }

    /** Seat numbers currently held by open orders. */
    public function takenSeatNumbers(): array
    {
        return $this->openOrders()->get(['id', 'seats', 'seat_number'])->flatMap(fn (Order $o) => $o->seatList())->all();
    }

    /** Most persons a new group can be at this table right now. */
    public function maxGuests(): int
    {
        return $this->isShared() ? $this->seatsFree() : $this->capacity;
    }

    public function seatsFree(): int
    {
        return max(0, $this->capacity - $this->seatsTaken());
    }

    public function label(): string
    {
        return 'Table '.$this->table_number.($this->name ? ' – '.$this->name : '');
    }
}
