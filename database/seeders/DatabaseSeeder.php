<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Model events stay enabled: slugs and secure QR tokens are generated in model hooks.
    public function run(): void
    {
        $this->call([
            PlatformSeeder::class,       // categories, theme presets, settings, admin accounts
            DemoRestaurantSeeder::class, // demo restaurants with menu, tables, khata, earnings
            DemoImageSeeder::class,      // demo photos: covers, logos, dishes, offers, gallery
        ]);
    }
}
