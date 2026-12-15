<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\RestaurantCategory;
use App\Models\ThemePreset;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['North Indian', 'fa-bowl-rice'], ['South Indian', 'fa-plate-wheat'], ['Fast Food', 'fa-burger'],
            ['Chinese', 'fa-bowl-food'], ['Cafe', 'fa-mug-saucer'], ['Bakery & Desserts', 'fa-cake-candles'],
            ['Thali / Mess', 'fa-utensils'], ['Biryani', 'fa-drumstick-bite'], ['Pizza', 'fa-pizza-slice'], ['Pure Veg', 'fa-leaf'],
        ];
        foreach ($categories as $i => [$name, $icon]) {
            RestaurantCategory::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'sort_order' => $i, 'is_active' => true]);
        }

        $presets = [
            'Modern Restaurant' => ['#ff5a1f', '#1f2937', '#f7f7fb', '#1f2937', '#ff5a1f', 'Plus Jakarta Sans', 'rounded', 'cover', 'light', true],
            'Premium' => ['#b8860b', '#111111', '#faf7f0', '#1a1a1a', '#111111', 'Playfair Display', 'outline', 'centered', 'light', false],
            'Classic' => ['#8b1e1e', '#3b2f2f', '#fffaf3', '#2b2118', '#8b1e1e', 'Lora', 'sharp', 'cover', 'light', false],
            'Minimal' => ['#111827', '#6b7280', '#ffffff', '#111827', '#111827', 'Inter', 'outline', 'compact', 'light', false],
            'Dark Food Theme' => ['#ffb020', '#ff5a1f', '#121316', '#f3f4f6', '#ff7a1a', 'Poppins', 'elevated', 'cover', 'dark', false],
            'Fresh Green' => ['#16a34a', '#14532d', '#f4fbf6', '#0f2d1a', '#16a34a', 'Nunito', 'rounded', 'cover', 'light', false],
        ];
        foreach ($presets as $name => [$p, $s, $bg, $t, $b, $font, $card, $header, $mode, $default]) {
            ThemePreset::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'settings' => [
                    'primary_color' => $p, 'secondary_color' => $s, 'background_color' => $bg, 'text_color' => $t,
                    'button_color' => $b, 'font_family' => $font, 'card_style' => $card, 'header_style' => $header, 'mode' => $mode,
                ],
                'is_default' => $default,
                'is_active' => true,
            ]);
        }

        foreach (PlatformSetting::DEFAULTS as $k => $v) {
            PlatformSetting::firstOrCreate(['key' => $k], ['value' => $v]);
        }
        PlatformSetting::put('site_name', 'MyRestaurant');

        User::updateOrCreate(['email' => 'superadmin@myrestaurant.test'], [
            'name' => 'Super Admin',
            'mobile' => '9000000001',
            'password' => 'Admin@12345',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        User::updateOrCreate(['email' => 'moderator@myrestaurant.test'], [
            'name' => 'Review Moderator',
            'password' => 'Admin@12345',
            'role' => User::ROLE_ADMIN,
            'permissions' => ['manage_reviews', 'manage_customers', 'view_reports'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
