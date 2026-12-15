<?php

namespace Tests\Feature;

use App\Models\KhataAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

/** One restaurant must never reach another restaurant's private data. */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    public function test_owner_cannot_touch_another_restaurants_records(): void
    {
        $item = $this->spice->menuItems()->first();
        $daily = $this->spice->dailyMenuItems()->first();
        $table = $this->spice->tables()->first();
        $account = KhataAccount::where('restaurant_id', $this->spice->id)->first();
        $offer = $this->spice->offers()->first();

        $this->actingAs($this->cafeOwner);

        $this->get(route('owner.menu.edit', $item))->assertNotFound();
        $this->put(route('owner.menu.update', $item), ['name' => 'Hacked', 'regular_price' => 1])->assertNotFound();
        $this->delete(route('owner.menu.destroy', $item))->assertNotFound();
        $this->patch(route('owner.daily-menu.toggle', [$daily, 'is_available']))->assertNotFound();
        $this->post(route('owner.tables.action', $table), ['action' => 'release'])->assertNotFound();
        $this->get(route('owner.tables.qr.png', $table))->assertNotFound();
        $this->get(route('owner.khata.show', $account))->assertNotFound();
        $this->post(route('owner.khata.payment', $account), ['amount' => 1, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash'])->assertNotFound();
        $this->get(route('owner.khata.ledger', $account))->assertNotFound();
        $this->get(route('owner.offers.edit', $offer))->assertNotFound();

        $this->assertNotSame('Hacked', $item->fresh()->name);
        $this->assertNotNull($item->fresh());
    }

    public function test_owner_lists_only_show_own_data(): void
    {
        $this->actingAs($this->cafeOwner)->get(route('owner.khata.index'))
            ->assertOk()->assertDontSee('Rahul Verma')->assertDontSee('9822012345');
    }

    public function test_cannot_assign_foreign_menu_category(): void
    {
        $foreignCategory = $this->spice->menuCategories()->first();
        $this->actingAs($this->cafeOwner)->post(route('owner.menu.store'), [
            'name' => 'Sneaky', 'regular_price' => 100, 'menu_category_id' => $foreignCategory->id, 'is_available' => 1,
        ])->assertSessionHasErrors('menu_category_id');
    }

    public function test_owner_session_cannot_open_admin_portal(): void
    {
        $this->actingAs($this->owner)->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_session_cannot_open_owner_portal(): void
    {
        $this->actingAs($this->superAdmin, 'admin')->get('/owner/menu')->assertRedirect(route('owner.login'));
    }

    public function test_admin_without_permission_gets_403(): void
    {
        $mod = \App\Models\User::where('email', 'moderator@myrestaurant.test')->first();
        $this->actingAs($mod, 'admin')->get(route('admin.restaurants.index'))->assertForbidden();
        $this->actingAs($mod, 'admin')->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($mod, 'admin')->get(route('admin.reviews.index'))->assertOk();
    }
}
