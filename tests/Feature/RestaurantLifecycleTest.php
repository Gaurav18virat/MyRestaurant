<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Models\Review;
use App\Notifications\NewRestaurantRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

class RestaurantLifecycleTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    public function test_registration_is_pending_notifies_admin_and_is_hidden_until_approved(): void
    {
        Notification::fake();

        $this->post(route('owner.register'), [
            'restaurant_name' => 'Taco Town', 'owner_name' => 'Maria', 'email' => 'maria@example.com', 'mobile' => '9123400000',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'address' => '1 Main St', 'city' => 'Mumbai',
            'restaurant_category_id' => RestaurantCategory::first()->id, 'terms' => '1',
        ])->assertRedirect(route('owner.dashboard'));

        $r = Restaurant::where('name', 'Taco Town')->firstOrFail();
        $this->assertSame('pending', $r->status);
        Notification::assertSentTo($this->superAdmin, NewRestaurantRegistered::class);

        $this->get(route('restaurant.show', $r->slug))->assertNotFound();
        $this->get(route('owner.menu.index'))->assertRedirect(route('owner.dashboard')); // locked while pending

        $this->actingAs($this->superAdmin, 'admin')->post(route('admin.restaurants.status', $r), ['action' => 'approve'])->assertRedirect();
        $this->get(route('restaurant.show', $r->fresh()->slug))->assertOk()->assertSee('Taco Town');

        $this->post(route('admin.restaurants.status', $r), ['action' => 'deactivate']);
        $this->get(route('restaurant.show', $r->slug))->assertNotFound();
        $this->get(route('restaurants.index'))->assertDontSee('Taco Town');
    }

    public function test_reject_requires_reason(): void
    {
        $pending = Restaurant::where('status', 'pending')->first();
        $this->actingAs($this->superAdmin, 'admin')->post(route('admin.restaurants.status', $pending), ['action' => 'reject'])
            ->assertSessionHasErrors('reason');
    }

    public function test_review_flow_with_moderation_and_duplicate_protection(): void
    {
        $data = ['customer_name' => 'Tester', 'rating' => 5, 'title' => 'Amazing food', 'body' => 'Loved the thali and the service.'];
        $this->post(route('reviews.store', 'spice-garden'), $data)->assertRedirect();
        $review = Review::where('title', 'Amazing food')->firstOrFail();
        $this->assertSame('pending', $review->status);
        $this->get(route('restaurant.show', 'spice-garden'))->assertDontSee('Amazing food');

        // same device again within 24h => rejected
        $this->post(route('reviews.store', 'spice-garden'), ['title' => 'Again', 'body' => 'Another review text here'] + $data)->assertSessionHasErrors('body');

        $this->actingAs($this->superAdmin, 'admin')->patchJson(route('admin.reviews.update', $review), ['status' => 'approved'])->assertOk();
        $this->get(route('restaurant.show', 'spice-garden'))->assertSee('Amazing food');
    }

    public function test_logo_upload_is_validated_and_re_encoded(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner);

        $this->post(route('owner.profile.image', 'logo'), ['image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('image');
        $this->post(route('owner.profile.image', 'logo'), ['image' => UploadedFile::fake()->image('tiny.png', 20, 20)])
            ->assertSessionHasErrors('image');

        $this->post(route('owner.profile.image', 'logo'), ['image' => UploadedFile::fake()->image('logo.png', 400, 400)])
            ->assertSessionHasNoErrors();
        $path = $this->spice->profile()->first()->logo_path;
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);

        $this->delete(route('owner.profile.image.delete', 'logo'));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_daily_menu_shows_today_and_out_of_stock(): void
    {
        $this->get(route('restaurant.show', 'spice-garden'))->assertOk()
            ->assertSee('Special Veg Thali')->assertSee('Out of Stock')->assertSee("Today's Menu", false);
    }

    public function test_daily_menu_scheduling_for_multiple_days(): void
    {
        $this->actingAs($this->owner)->post(route('owner.daily-menu.store'), [
            'name' => 'Sunday Feast', 'price' => 299, 'meal_type' => 'lunch', 'menu_date' => $this->spice->today(),
            'repeat_until' => $this->spice->now()->addDays(2)->toDateString(), 'is_veg' => 1, 'is_available' => 1, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->spice->dailyMenuItems()->where('name', 'Sunday Feast')->count());
    }
}
