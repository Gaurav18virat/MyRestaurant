<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantTheme;
use App\Models\ThemePreset;

class ThemeService
{
    public const FALLBACK = [
        'primary_color' => '#ff5a1f',
        'secondary_color' => '#1f2937',
        'background_color' => '#f7f7fb',
        'text_color' => '#1f2937',
        'button_color' => '#ff5a1f',
        'font_family' => 'Plus Jakarta Sans',
        'card_style' => 'rounded',
        'header_style' => 'cover',
        'mode' => 'light',
    ];

    /** Effective settings: restaurant theme → platform default preset → built-in fallback. */
    public function settingsFor(Restaurant $restaurant): array
    {
        $theme = $restaurant->relationLoaded('theme') ? $restaurant->theme : $restaurant->theme()->first();
        if ($theme) {
            return array_merge(self::FALLBACK, array_filter($theme->only(RestaurantTheme::SETTING_KEYS)));
        }

        return $this->platformDefault();
    }

    public function platformDefault(): array
    {
        $preset = ThemePreset::where('is_default', true)->where('is_active', true)->first();

        return array_merge(self::FALLBACK, $preset?->settings ?? []);
    }

    /** CSS custom properties consumed by public/css/restaurant-theme.css */
    public function cssVariables(array $s): string
    {
        $radius = match ($s['card_style']) {
            'sharp' => '4px',
            'outline', 'elevated' => '14px',
            default => '20px',
        };
        $shadow = match ($s['card_style']) {
            'elevated' => '0 12px 32px rgba(0,0,0,.12)',
            'outline', 'sharp' => 'none',
            default => '0 4px 18px rgba(0,0,0,.06)',
        };
        $border = $s['card_style'] === 'outline' ? '1px solid '.$s['primary_color'].'55' : '1px solid rgba(0,0,0,.04)';
        $surface = $s['mode'] === 'dark' ? 'rgba(255,255,255,.06)' : '#ffffff';
        $muted = $s['mode'] === 'dark' ? 'rgba(255,255,255,.62)' : 'rgba(0,0,0,.55)';

        $vars = [
            '--rt-primary' => $s['primary_color'],
            '--rt-secondary' => $s['secondary_color'],
            '--rt-bg' => $s['background_color'],
            '--rt-text' => $s['text_color'],
            '--rt-button' => $s['button_color'],
            '--rt-font' => "'".$s['font_family']."', system-ui, sans-serif",
            '--rt-radius' => $radius,
            '--rt-shadow' => $shadow,
            '--rt-border' => $border,
            '--rt-surface' => $surface,
            '--rt-muted' => $muted,
        ];

        return collect($vars)->map(fn ($v, $k) => $k.':'.e($v))->implode(';');
    }

    public static function fontUrl(string $font): string
    {
        return 'https://fonts.googleapis.com/css2?family='.str_replace(' ', '+', $font).':wght@400;500;600;700;800&display=swap';
    }
}
