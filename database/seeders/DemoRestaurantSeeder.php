<?php

namespace Database\Seeders;

use App\Models\DailyMenuItem;
use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Models\Review;
use App\Models\User;
use App\Services\KhataService;
use App\Services\RestaurantRegistrationService;
use App\Services\TableReservationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoRestaurantSeeder extends Seeder
{
    public function run(RestaurantRegistrationService $registration, KhataService $khata, TableReservationService $tables): void
    {
        $admin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

        // 1) Fully set-up, approved demo restaurant --------------------------------
        $spice = $this->restaurant($registration, [
            'owner' => ['Rajesh Sharma', 'owner@myrestaurant.test', '9876543210'],
            'name' => 'Spice Garden', 'address' => '12, MG Road, Near City Mall', 'city' => 'Pune', 'category' => 'north-indian',
            'description' => "Family restaurant serving home-style North Indian thalis, tandoor specials and fresh rotis since 2009.\nAC dining · Family section · Parking available",
            'lat' => 18.5204, 'lng' => 73.8567, 'featured' => true,
        ]);
        $registration->changeStatus($spice, 'approve', $admin);
        $this->menu($spice);
        $this->extras($spice);

        $owner = $spice->owner;
        // Table 5 is a public (shared) table: 4 strangers can each take a seat with their own bill.
        foreach ([[1, 2, 'standard', 'family'], [2, 4, 'standard', 'family'], [3, 6, 'family', 'family'], [4, 4, 'booth', 'family'], [5, 4, 'outdoor', 'shared'], [6, 8, 'vip', 'family']] as [$n, $cap, $type, $seating]) {
            $spice->tables()->create(['table_number' => (string) $n, 'capacity' => $cap, 'table_type' => $type, 'seating' => $seating, 'name' => $type === 'vip' ? 'Private room' : ($seating === 'shared' ? 'Common table' : null)]);
        }
        $t2 = $spice->tables()->where('table_number', '2')->first();
        $tables->reserveViaQr($t2->qr_token, 'Rahul', '127.0.0.1');
        $t4 = $spice->tables()->where('table_number', '4')->first();
        $tables->ownerAction($t4, 'occupy', $owner, 'Walk-in family');

        // Khata customers & ledger (Rahul: 5,000 purchases, 2,000 paid => 3,000 due)
        $today = $spice->now();
        $rahul = $khata->openAccount($spice, 'Rahul Verma', '9822012345', 'monthly');
        $khata->addPurchase($rahul, ['transaction_date' => $today->copy()->subDays(20)->toDateString(), 'description' => 'Lunch thali x10 (week 1–2)', 'amount' => 1500, 'amount_paid' => 0], $owner);
        $khata->addPurchase($rahul, ['transaction_date' => $today->copy()->subDays(12)->toDateString(), 'description' => 'Family dinner', 'amount' => 2500, 'amount_paid' => 1000, 'payment_method' => 'digital'], $owner);
        $khata->addPurchase($rahul, ['transaction_date' => $today->copy()->subDays(3)->toDateString(), 'description' => 'Lunch thali x6', 'amount' => 1000, 'amount_paid' => 500, 'payment_method' => 'cash'], $owner);
        $khata->recordPayment($rahul, ['payment_date' => $today->toDateString(), 'amount' => 500, 'payment_method' => 'cash', 'note' => 'Part payment'], $owner);

        $priya = $khata->openAccount($spice, 'Priya Kulkarni', '9890011122', 'regular');
        $khata->addPurchase($priya, ['transaction_date' => $today->copy()->subDays(6)->toDateString(), 'description' => 'Tiffin – 5 days', 'amount' => 750, 'amount_paid' => 750, 'payment_method' => 'digital'], $owner);

        $amit = $khata->openAccount($spice, 'Amit Patil', '9765432109', 'regular');
        $khata->addPurchase($amit, ['transaction_date' => $today->copy()->subDays(2)->toDateString(), 'description' => 'Dinner for 3', 'amount' => 1200, 'amount_paid' => 0], $owner);

        // Direct walk-in sales over the last 14 days
        DB::transaction(function () use ($spice, $owner, $today) {
            for ($d = 13; $d >= 0; $d--) {
                foreach (['cash' => [2, 6], 'digital' => [3, 8]] as $method => [$min, $max]) {
                    $spice->earningsRecords()->create([
                        'entry_type' => 'direct_sale', 'payment_method' => $method, 'is_received' => true,
                        'amount' => random_int($min, $max) * 450, 'record_date' => $today->copy()->subDays($d)->toDateString(),
                        'description' => 'Daily '.$method.' sales', 'created_by' => $owner->id,
                    ]);
                }
            }
        });

        $this->demoOrders($spice, $owner);

        // 2) Second approved restaurant ---------------------------------------
        $cafe = $this->restaurant($registration, [
            'owner' => ['Neha Iyer', 'cafe@myrestaurant.test', '9123456780'],
            'name' => 'Brew & Bite Cafe', 'address' => 'Shop 4, FC Road', 'city' => 'Pune', 'category' => 'cafe',
            'description' => 'Specialty coffee, all-day breakfast and fresh bakes.', 'lat' => 18.5236, 'lng' => 73.8411, 'featured' => false,
        ]);
        $registration->changeStatus($cafe, 'approve', $admin);
        $cafe->theme()->update(['primary_color' => '#7c4a2d', 'secondary_color' => '#2b1d14', 'background_color' => '#fbf7f2', 'text_color' => '#2b1d14', 'button_color' => '#7c4a2d', 'font_family' => 'Poppins']);
        $cat = $cafe->menuCategories()->create(['name' => 'Coffee', 'sort_order' => 1]);
        foreach ([['Cappuccino', 160, null], ['Cold Brew', 190, 170], ['Hazelnut Latte', 210, null]] as [$n, $p, $sp]) {
            $cafe->menuItems()->create(['menu_category_id' => $cat->id, 'name' => $n, 'regular_price' => $p, 'special_price' => $sp, 'is_veg' => true]);
        }
        $cafe->dailyMenuItems()->create(['name' => 'Avocado Toast', 'price' => 240, 'meal_type' => 'breakfast', 'menu_date' => $cafe->today(), 'is_veg' => true, 'description' => 'Sourdough, smashed avocado, chilli flakes']);
        $cafe->tables()->create(['table_number' => '1', 'capacity' => 2]);
        $cafe->tables()->create(['table_number' => '2', 'capacity' => 4]);

        // 3) Pending registration (shows in admin approval queue, hidden publicly) ----
        $this->restaurant($registration, [
            'owner' => ['Vikram Rao', 'pending@myrestaurant.test', '9988776655'],
            'name' => 'Dum Biryani House', 'address' => 'Koregaon Park Lane 5', 'city' => 'Pune', 'category' => 'biryani',
            'description' => 'Hyderabadi dum biryani.', 'lat' => null, 'lng' => null, 'featured' => false,
        ]);
    }

    /**
     * Two table-QR orders: one being prepared (table 4) and one completed & paid (table 1).
     * Created directly (not via OrderService::place) so seeding works even when the restaurant is closed.
     */
    private function demoOrders(Restaurant $r, User $owner): void
    {
        $items = $r->menuItems()->where('is_available', true)->orderBy('id')->get();
        if ($items->count() < 3) {
            return;
        }
        $make = function (string $tableNo, int $number, string $status, ?string $name, array $lines) use ($r) {
            $order = \App\Models\Order::create([
                'restaurant_id' => $r->id,
                'restaurant_table_id' => $r->tables()->where('table_number', $tableNo)->value('id'),
                'order_date' => $r->today(), 'daily_number' => $number, 'customer_name' => $name,
                'device_key' => \Illuminate\Support\Str::random(40), 'status' => $status,
                'rounds' => 1, 'seen_rounds' => 1, 'last_items_at' => now(), 'accepted_at' => now(),
            ]);
            foreach ($lines as [$item, $qty]) {
                $price = \App\Services\OrderService::priceOf($item);
                $order->items()->create(['restaurant_id' => $r->id, 'menu_item_id' => $item->id, 'name' => $item->name, 'is_veg' => $item->is_veg,
                    'unit_price' => $price, 'quantity' => $qty, 'line_total' => $price * $qty, 'round' => 1]);
            }
            $order->update(['total' => $order->items()->sum('line_total')]);

            return $order;
        };

        $done = $make('1', 1, 'served', 'Sneha', [[$items[0], 2], [$items[1], 1]]);
        app(\App\Services\OrderService::class)->complete($done, 'digital', $owner);
        $make('4', 2, 'preparing', 'Walk-in family', [[$items[0], 1], [$items[2], 3]]);
    }

    private function restaurant(RestaurantRegistrationService $registration, array $d): Restaurant
    {
        $restaurant = $registration->register([
            'owner_name' => $d['owner'][0], 'email' => $d['owner'][1], 'mobile' => $d['owner'][2], 'password' => 'Owner@12345',
            'restaurant_name' => $d['name'], 'address' => $d['address'], 'city' => $d['city'],
            'restaurant_category_id' => RestaurantCategory::where('slug', $d['category'])->value('id'),
            'timezone' => 'Asia/Kolkata',
        ]);
        $restaurant->update(['is_featured' => $d['featured']]);
        $restaurant->profile()->update([
            'description' => $d['description'], 'latitude' => $d['lat'], 'longitude' => $d['lng'],
            'instagram_url' => 'https://instagram.com/'.str_replace(' ', '', strtolower($d['name'])),
            'whatsapp_number' => '91'.$d['owner'][2],
        ]);

        return $restaurant->fresh();
    }

    private function menu(Restaurant $r): void
    {
        $menu = [
            'Starters' => [['Paneer Tikka', 'Char-grilled cottage cheese with mint chutney', 260, 230, true], ['Chicken 65', 'Spicy fried chicken, curry leaves', 290, null, false], ['Veg Manchurian', 'Indo-Chinese classic', 210, null, true]],
            'Main Course' => [['Dal Makhani', 'Slow-cooked black lentils, butter & cream', 240, null, true], ['Butter Chicken', 'Tandoori chicken in tomato-butter gravy', 340, 310, false], ['Kadai Paneer', 'Paneer with bell peppers & kadai masala', 280, null, true], ['Mutton Rogan Josh', 'Kashmiri style slow-cooked mutton', 420, null, false]],
            'Breads' => [['Butter Naan', 'Tandoor baked', 50, null, true], ['Tandoori Roti', 'Whole wheat', 30, null, true], ['Garlic Naan', 'With fresh garlic & coriander', 70, null, true]],
            'Rice & Biryani' => [['Jeera Rice', 'Basmati with cumin', 160, null, true], ['Chicken Dum Biryani', 'Served with raita & salan', 320, 290, false], ['Veg Pulao', 'Fragrant vegetable rice', 190, null, true]],
            'Desserts & Drinks' => [['Gulab Jamun (2 pcs)', 'Warm, soaked in rose syrup', 90, null, true], ['Sweet Lassi', 'Thick Punjabi lassi', 80, null, true], ['Masala Chaas', 'Spiced buttermilk', 50, null, true]],
        ];
        $order = 0;
        foreach ($menu as $category => $items) {
            $cat = $r->menuCategories()->create(['name' => $category, 'sort_order' => $order++]);
            foreach ($items as $i => [$name, $desc, $price, $special, $veg]) {
                $r->menuItems()->create([
                    'menu_category_id' => $cat->id, 'name' => $name, 'description' => $desc, 'regular_price' => $price,
                    'special_price' => $special, 'is_veg' => $veg, 'is_available' => ! ($name === 'Mutton Rogan Josh'), 'sort_order' => $i,
                ]);
            }
        }

        // Today's special + tomorrow (scheduled)
        $daily = [
            ['breakfast', 'Aloo Paratha with Curd', 'Two stuffed parathas, butter, curd & pickle', 120, true, true],
            ['breakfast', 'Poha & Chai', 'Indori poha with sev and a cutting chai', 70, true, true],
            ['lunch', 'Special Veg Thali', 'Dal, 2 sabzi, 3 roti, rice, salad & sweet', 180, true, true],
            ['lunch', 'Non-Veg Thali', 'Chicken curry, dal, 3 roti, rice & salad', 240, false, true],
            ['lunch', 'Rajma Chawal', 'Home-style rajma with jeera rice', 150, true, false],
            ['dinner', 'Paneer Butter Masala Combo', 'With 2 butter naan & salad', 260, true, true],
            ['dinner', 'Chicken Biryani (Full)', 'Dum biryani with raita', 320, false, true],
            ['snacks', 'Samosa (2 pcs)', 'With tamarind & mint chutney', 40, true, true],
            ['beverages', 'Fresh Lime Soda', 'Sweet or salted', 60, true, true],
        ];
        foreach ([$r->today(), $r->now()->addDay()->toDateString()] as $date) {
            foreach ($daily as [$meal, $name, $desc, $price, $veg, $available]) {
                DailyMenuItem::create([
                    'restaurant_id' => $r->id, 'name' => $name, 'description' => $desc, 'price' => $price, 'meal_type' => $meal,
                    'menu_date' => $date, 'is_veg' => $veg, 'is_available' => $available, 'is_active' => true,
                ]);
            }
        }
    }

    private function extras(Restaurant $r): void
    {
        $today = $r->now();
        $r->offers()->create(['title' => 'Weekend Thali Fest', 'description' => 'Flat discount on all thalis every weekend.', 'discount_type' => 'percentage', 'discount_value' => 15, 'start_date' => $today->copy()->subDays(2)->toDateString(), 'end_date' => $today->copy()->addDays(20)->toDateString(), 'is_active' => true]);
        $r->offers()->create(['title' => 'Family Combo Saver', 'description' => 'On bills above ₹1,500', 'discount_type' => 'fixed', 'discount_value' => 200, 'start_date' => $today->toDateString(), 'end_date' => $today->copy()->addDays(30)->toDateString(), 'is_active' => true]);
        $r->announcements()->create(['title' => 'New tandoor menu!', 'body' => 'Try our new tandoori platters available every evening from 7 PM.', 'is_active' => true]);
        $r->holidays()->create(['holiday_date' => $today->copy()->addDays(10)->toDateString(), 'reason' => 'Staff holiday']);

        // Open late on Friday & Saturday (closes after midnight)
        $r->hours()->whereIn('day_of_week', [5, 6])->update(['close_time' => '01:00', 'dinner_end' => '00:30']);

        $reviews = [
            ['Ananya', 5, 'Best thali in Pune!', 'Fresh rotis, perfectly balanced dal and super quick service. The special veg thali is great value.', 'approved'],
            ['Karan', 4, 'Great butter chicken', 'Rich gravy and soft naans. Weekend crowd is heavy, so reserve via QR.', 'approved'],
            ['Meera', 4, 'Lovely family place', 'Clean, spacious and the staff is polite. Gulab jamun was warm and soft.', 'approved'],
            ['Guest', 2, 'Slow on Sunday', 'Food was good but we waited 40 minutes on Sunday lunch.', 'pending'],
        ];
        foreach ($reviews as [$name, $rating, $title, $body, $status]) {
            Review::create(['restaurant_id' => $r->id, 'customer_name' => $name, 'rating' => $rating, 'title' => $title, 'body' => $body, 'status' => $status, 'ip_address' => '127.0.0.1']);
        }
    }
}
