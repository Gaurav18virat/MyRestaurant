<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemePreset extends Model
{
    protected $fillable = ['name', 'slug', 'settings', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }
}
