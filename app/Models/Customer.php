<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** End customer. Authenticates with mobile OTP on the "customer" guard. */
class Customer extends Authenticatable
{
    use SoftDeletes;

    protected $fillable = ['name', 'mobile', 'email', 'is_active', 'last_login_at'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    /** Customers have no password; OTP is the only factor. */
    public function getAuthPassword(): string
    {
        return '';
    }

    public function khataAccounts(): HasMany
    {
        return $this->hasMany(KhataAccount::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class, 'customer_favorites')->withTimestamps();
    }

    public function maskedMobile(): string
    {
        return mask_mobile($this->mobile);
    }
}
