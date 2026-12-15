<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantTheme extends Model
{
    use BelongsToRestaurant;

    public const FONTS = ['Plus Jakarta Sans', 'Poppins', 'Inter', 'Playfair Display', 'Lora', 'Nunito', 'Montserrat'];
    public const CARD_STYLES = ['rounded', 'sharp', 'elevated', 'outline'];
    public const HEADER_STYLES = ['cover', 'compact', 'centered'];
    public const SETTING_KEYS = [
        'primary_color', 'secondary_color', 'background_color', 'text_color', 'button_color',
        'font_family', 'card_style', 'header_style', 'mode',
    ];

    protected $fillable = [
        'restaurant_id', 'theme_preset_id', 'primary_color', 'secondary_color', 'background_color',
        'text_color', 'button_color', 'font_family', 'card_style', 'header_style', 'mode',
    ];

    public function preset(): BelongsTo
    {
        return $this->belongsTo(ThemePreset::class, 'theme_preset_id');
    }
}
