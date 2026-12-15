<?php

namespace Tests\Feature;

use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

class TableReservationTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    private function table(string $number = '1'): RestaurantTable
    {
        return $this->spice->tables()->where('table_number', $number)->firstOrFail();
    }

    public function test_qr_page_shows_restaurant_and_table(): void
    {
        $t = $this->table();
        $this->get(route('qr.table', $t->qr_token))
            ->assertOk()->assertSee('Spice Garden')->assertSee('Reserve this table');
    }

    public function test_customer_can_reserve_with_optional_name_and_second_scan_is_rejected(): void
    {
        $t = $this->table();

        $this->postJson(route('qr.reserve', $t->qr_token), ['customer_name' => 'Rahul'])
            ->assertOk()->assertJson(['ok' => true, 'customer_name' => 'Rahul']);

        $this->assertSame('reserved', $t->fresh()->status);
        $this->assertDatabaseHas('table_reservations', ['restaurant_table_id' => $t->id, 'customer_name' => 'Rahul', 'status' => 'reserved']);

        // A different customer (fresh session) scanning the same QR
        $this->flushSession();
        $this->postJson(route('qr.reserve', $t->qr_token), [])
            ->assertStatus(409)->assertJson(['message' => 'This table is already reserved.']);

        $this->assertSame(1, $t->reservations()->count());
    }

    public function test_reservation_without_name_is_allowed(): void
    {
        $t = $this->table('3');
        $this->postJson(route('qr.reserve', $t->qr_token), ['customer_name' => ''])->assertOk()->assertJson(['customer_name' => null]);
    }

    public function test_owner_release_makes_table_available_again(): void
    {
        $t = $this->table();
        $this->postJson(route('qr.reserve', $t->qr_token))->assertOk();

        $this->actingAs($this->owner)->postJson(route('owner.tables.action', $t), ['action' => 'release'])
            ->assertOk()->assertJsonPath('table.status', 'available');

        $this->flushSession();
        $this->postJson(route('qr.reserve', $t->qr_token))->assertOk();
    }

    public function test_owner_status_actions(): void
    {
        $t = $this->table('5');
        $this->actingAs($this->owner);
        $this->postJson(route('owner.tables.action', $t), ['action' => 'reserve', 'customer_name' => 'Walk-in'])->assertOk();
        $this->postJson(route('owner.tables.action', $t), ['action' => 'reserve'])->assertStatus(409);
        $this->postJson(route('owner.tables.action', $t), ['action' => 'occupy'])->assertJsonPath('table.status', 'occupied');
        $this->postJson(route('owner.tables.action', $t), ['action' => 'available'])->assertJsonPath('table.status', 'available');
        $this->assertSame(0, $t->reservations()->whereIn('status', ['reserved', 'occupied'])->count());
    }

    public function test_regenerated_qr_invalidates_old_token(): void
    {
        $t = $this->table();
        $old = $t->qr_token;
        $this->actingAs($this->owner)->post(route('owner.tables.regenerate', $t))->assertRedirect();

        $this->get(route('qr.table', $old))->assertNotFound();
        $this->get(route('qr.table', $t->fresh()->qr_token))->assertOk();
    }

    public function test_unknown_token_and_inactive_restaurant_return_404(): void
    {
        $this->get('/t/'.str_repeat('a', 48))->assertNotFound();

        $t = $this->table();
        $this->spice->update(['is_active' => false]);
        $this->get(route('qr.table', $t->qr_token))->assertNotFound();
        $this->postJson(route('qr.reserve', $t->qr_token))->assertStatus(409);
    }

    public function test_qr_png_download(): void
    {
        $res = $this->actingAs($this->owner)->get(route('owner.tables.qr.png', [$this->table(), 'download' => 1]));
        $res->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $res->getContent());
    }

    public function test_khata_registration_from_qr_never_duplicates_customer(): void
    {
        $t = $this->table();
        $this->postJson(route('qr.khata', $t->qr_token), ['name' => 'Rahul', 'mobile' => '+91 98220 12345'])->assertOk();
        $this->postJson(route('qr.khata', $t->qr_token), ['name' => 'Someone Else', 'mobile' => '9822012345'])->assertOk();

        $this->assertSame(1, \App\Models\Customer::where('mobile', '9822012345')->count());
        $this->assertSame(1, \App\Models\KhataAccount::where('restaurant_id', $this->spice->id)
            ->whereHas('customer', fn ($q) => $q->where('mobile', '9822012345'))->count());

        $this->postJson(route('qr.khata', $t->qr_token), ['name' => 'X', 'mobile' => '12345'])->assertStatus(422);
    }
}
