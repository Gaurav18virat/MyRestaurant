<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OWNER = 'owner';

    /** Permissions that can be granted to a (non-super) admin. */
    public const ADMIN_PERMISSIONS = [
        'manage_restaurants' => 'Restaurants (approve, edit, delete)',
        'manage_customers' => 'Customers',
        'manage_reviews' => 'Review moderation',
        'manage_categories' => 'Restaurant categories',
        'manage_themes' => 'Default themes',
        'manage_settings' => 'Platform settings',
        'view_reports' => 'Platform statistics & audit logs',
    ];

    protected $fillable = [
        'name', 'email', 'mobile', 'password', 'role', 'permissions', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function restaurant(): HasOne
    {
        return $this->hasOne(Restaurant::class);
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->role === self::ROLE_ADMIN && in_array($permission, $this->permissions ?? [], true);
    }
}
