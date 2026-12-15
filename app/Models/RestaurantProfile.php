<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RestaurantProfile extends Model
{
    protected $fillable = [
        'restaurant_id', 'description', 'logo_path', 'cover_path', 'phone', 'email', 'latitude', 'longitude',
        'facebook_url', 'instagram_url', 'twitter_url', 'website_url', 'whatsapp_number',
        'is_open', 'accepts_qr_orders', 'temporary_closed_until', 'closure_message',
    ];

    protected $attributes = ['accepts_qr_orders' => true];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'accepts_qr_orders' => 'boolean',
            'temporary_closed_until' => \App\Casts\DateOnly::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function directionsUrl(): ?string
    {
        if (! $this->hasLocation()) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination='.$this->latitude.','.$this->longitude;
    }

    public function mapEmbedUrl(): ?string
    {
        if (! $this->hasLocation()) {
            return null;
        }

        return 'https://maps.google.com/maps?q='.$this->latitude.','.$this->longitude.'&z=15&output=embed';
    }
}
