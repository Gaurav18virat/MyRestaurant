<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Restaurant extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id', 'restaurant_category_id', 'name', 'slug', 'address', 'city', 'timezone',
        'status', 'is_active', 'is_featured', 'rejection_reason', 'approved_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Restaurant $restaurant) {
            if (empty($restaurant->slug)) {
                $restaurant->slug = static::uniqueSlug($restaurant->name);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'restaurant';
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /** Only approved + active restaurants are ever shown publicly. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)->where('is_active', true);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === self::STATUS_APPROVED && $this->is_active && ! $this->trashed();
    }

    public function isOperational(): bool
    {
        return $this->isPubliclyVisible();
    }

    /** "Today" in the restaurant's own timezone. */
    public function now(): Carbon
    {
        return Carbon::now($this->timezone ?: config('app.timezone'));
    }

    public function today(): string
    {
        return $this->now()->toDateString();
    }

    // Relationships ---------------------------------------------------------

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RestaurantCategory::class, 'restaurant_category_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(RestaurantProfile::class)->withDefault();
    }

    public function theme(): HasOne
    {
        return $this->hasOne(RestaurantTheme::class);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(RestaurantHour::class)->orderBy('day_of_week');
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(RestaurantHoliday::class)->orderBy('holiday_date');
    }

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class)->orderBy('sort_order')->orderBy('name');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function dailyMenuItems(): HasMany
    {
        return $this->hasMany(DailyMenuItem::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderByDesc('created_at');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', Review::STATUS_APPROVED);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(TableReservation::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function khataAccounts(): HasMany
    {
        return $this->hasMany(KhataAccount::class);
    }

    public function earningsRecords(): HasMany
    {
        return $this->hasMany(EarningsRecord::class);
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_APPROVED && ! $this->is_active) {
            return 'Deactivated';
        }

        return ucfirst($this->status);
    }
}
