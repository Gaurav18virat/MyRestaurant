<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo photos for the demo restaurants: covers, logos, menu, today's menu, offers and gallery.
 *
 * Source files live in database/seeders/images/demo (committed with the project) and are
 * copied to the public disk under demo/. Records are matched by restaurant slug and dish
 * name, never by id, so it works after a fresh migrate. Safe to run again on its own:
 *   php artisan db:seed --class=DemoImageSeeder
 * Dishes without a matching photo keep the placeholder icon.
 */
class DemoImageSeeder extends Seeder
{
    private const SOURCE = 'seeders/images/demo';

    private const PROFILES = [
        'spice-garden' => ['logo' => 'profile/logo-spice.jpg', 'cover' => 'profile/cover-restaurant.jpg'],
        'brew-bite-cafe' => ['logo' => 'profile/logo-cafe.jpg', 'cover' => 'profile/cover-cafe.jpg'],
        'dum-biryani-house' => ['logo' => 'profile/logo-biryani.jpg', 'cover' => 'profile/cover-interior2.jpg'],
    ];

    /** Today's-menu dish name => photo (both seeded days share names). */
    private const DAILY = [
        'Aloo Paratha with Curd' => 'daily/currynaan.jpg',
        'Special Veg Thali' => 'daily/thali.jpg',
        'Non-Veg Thali' => 'daily/curry.jpg',
        'Rajma Chawal' => 'daily/rajma.jpg',
        'Paneer Butter Masala Combo' => 'daily/dal.jpg',
        'Chicken Biryani (Full)' => 'daily/biryani.jpg',
        'Samosa (2 pcs)' => 'daily/samosa.jpg',
        'Fresh Lime Soda' => 'daily/lemonade.jpg',
        'Avocado Toast' => 'daily/avotoast.jpg',
    ];

    private const OFFERS = [
        'Weekend Thali Fest' => 'offers/thali.jpg',
        'Family Combo Saver' => 'offers/spread.jpg',
    ];

    private const GALLERY = [
        'spice-garden' => [
            'gallery/restaurant.jpg' => 'Our dining hall',
            'gallery/biryani.jpg' => 'Chicken dum biryani',
            'gallery/butterchicken.jpg' => 'Signature butter chicken',
            'gallery/spread.jpg' => 'Weekend family spread',
            'gallery/dish.jpg' => "Chef's plating",
            'gallery/interior2.jpg' => 'Evening ambience',
            'gallery/food.jpg' => 'Grill specials',
            'gallery/bowl.jpg' => 'Fresh salads',
        ],
        'brew-bite-cafe' => [
            'gallery/cafe.jpg' => 'Cosy corner',
            'gallery/latte.jpg' => 'Hazelnut latte',
            'gallery/avotoast.jpg' => 'Avocado toast',
            'gallery/icedcoffee.jpg' => 'Cold brew',
        ],
    ];

    public function run(): void
    {
        $this->copyFiles();

        $restaurants = Restaurant::whereIn('slug', array_keys(self::PROFILES))->get()->keyBy('slug');
        $counts = ['menu' => 0, 'daily' => 0, 'offers' => 0, 'gallery' => 0, 'profiles' => 0];

        foreach ($restaurants as $slug => $restaurant) {
            if ($restaurant->profile) {
                $restaurant->profile->update([
                    'logo_path' => $this->path(self::PROFILES[$slug]['logo']),
                    'cover_path' => $this->path(self::PROFILES[$slug]['cover']),
                ]);
                $counts['profiles']++;
            }

            // Regular menu: photo file is named after the dish slug, e.g. menu/paneer-tikka.jpg
            foreach ($restaurant->menuItems as $item) {
                $file = 'menu/'.Str::slug($item->name).'.jpg';
                if ($this->exists($file)) {
                    $item->update(['image_path' => $this->path($file)]);
                    $counts['menu']++;
                }
            }

            foreach ($restaurant->dailyMenuItems as $item) {
                if (isset(self::DAILY[$item->name])) {
                    $item->update(['image_path' => $this->path(self::DAILY[$item->name])]);
                    $counts['daily']++;
                }
            }

            foreach ($restaurant->offers as $offer) {
                if (isset(self::OFFERS[$offer->title])) {
                    $offer->update(['image_path' => $this->path(self::OFFERS[$offer->title])]);
                    $counts['offers']++;
                }
            }

            // Replace only this seeder's own gallery rows; owner uploads are left alone.
            $restaurant->gallery()->where('image_path', 'like', 'demo/%')->delete();
            $order = 1;
            foreach (self::GALLERY[$slug] ?? [] as $file => $caption) {
                $restaurant->gallery()->create(['image_path' => $this->path($file), 'caption' => $caption, 'sort_order' => $order++]);
                $counts['gallery']++;
            }
        }

        $this->command?->info('Demo images: '.collect($counts)->map(fn ($n, $k) => "$k $n")->implode(', '));
    }

    private function copyFiles(): void
    {
        $disk = Storage::disk('public');
        foreach (File::allFiles(database_path(self::SOURCE)) as $file) {
            $disk->put($this->path(str_replace('\\', '/', $file->getRelativePathname())), File::get($file->getPathname()));
        }
    }

    private function exists(string $file): bool
    {
        return File::exists(database_path(self::SOURCE.'/'.$file));
    }

    private function path(string $file): string
    {
        return 'demo/'.$file;
    }
}
