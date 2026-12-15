<?php

namespace Tests\Feature;

use App\Models\KhataAccount;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

class TableOrderTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    private RestaurantTable $table;

    protected function setUp(): void
    {
        parent::setUp();
        // A Wednesday, lunch time — restaurant open.
        Carbon::setTestNow(Carbon::parse('2026-12-09 13:00', 'Asia/Kolkata'));
        $this->seedDemo();
        $this->table = $this->spice->tables()->where('table_number', '3')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function item(string $name): MenuItem
    {
        return $this->spice->menuItems()->where('name', $name)->firstOrFail();
    }

    private function line(MenuItem $item, int $qty): array
    {
        return ['type' => 'menu', 'id' => $item->id, 'qty' => $qty];
    }

    private function order(array $items, array $extra = [])
    {
        return $this->postJson(route('qr.order.place', $this->table->qr_token), ['items' => $items] + $extra);
    }

    private function someItems(): array
    {
        return $this->spice->menuItems()->where('is_available', true)->orderBy('id')->take(3)->get()->all();
    }

    public function test_menu_page_has_add_buttons_and_qr_page_links_to_it(): void
    {
        $this->get(route('qr.table', $this->table->qr_token))->assertOk()->assertSee('Order food from this table');
        $this->get(route('qr.menu', $this->table->qr_token))->assertOk()
            ->assertSee('data-key="menu:'.$this->someItems()[0]->id.'"', false)
            ->assertSee('Out of Stock');
    }

    public function test_customer_places_order_with_server_side_prices(): void
    {
        [$a, $b] = $this->someItems();
        $this->order([$this->line($a, 2), $this->line($b, 1), $this->line($a, 1)], ['customer_name' => 'Ravi', 'note' => 'less spicy'])
            ->assertOk()->assertJson(['ok' => true]);

        $order = Order::where('restaurant_table_id', $this->table->id)->latest('id')->firstOrFail();
        $expected = 3 * \App\Services\OrderService::priceOf($a) + \App\Services\OrderService::priceOf($b);
        $this->assertSame('new', $order->status);
        $this->assertSame('Ravi', $order->customer_name);
        $this->assertEquals($expected, (float) $order->total);
        $this->assertSame(2, $order->items()->count()); // duplicates merged
        $this->assertSame(3, $order->daily_number);      // two demo orders already today

        $this->get(route('qr.order', $this->table->qr_token))->assertOk()->assertSee('Order sent to the kitchen')->assertSee('#3');

        // Owner panel rings: the poll reports it as an alert
        $this->actingAs($this->owner)->getJson(route('owner.orders.poll'))
            ->assertOk()->assertJsonPath('alerts.0.number', '#3')->assertJsonPath('alerts.0.added', false);
    }

    public function test_customer_can_add_more_items_to_the_same_order(): void
    {
        [$a, $b] = $this->someItems();
        $this->order([$this->line($a, 1)])->assertOk();
        $order = Order::latest('id')->first();

        // Kitchen accepts → ringing stops
        $this->actingAs($this->owner)->postJson(route('owner.orders.action', $order), ['action' => 'accept'])->assertOk();
        $this->getJson(route('owner.orders.poll'))->assertJsonCount(0, 'alerts');

        // Customer adds more → same order, round 2, rings again as "added"
        $this->order([$this->line($b, 2)])->assertOk()->assertJsonPath('order', $order->number());
        $order->refresh();
        $this->assertSame(2, $order->rounds);
        $this->assertSame('preparing', $order->status);
        $this->assertEquals(\App\Services\OrderService::priceOf($a) + 2 * \App\Services\OrderService::priceOf($b), (float) $order->total);
        $this->getJson(route('owner.orders.poll'))->assertJsonPath('alerts.0.added', true)->assertJsonPath('alerts.0.items', 2);

        // Table 3 is a family table: another phone at it joins the same group order (one bill).
        // (Public tables give each phone its own seat + order — see TableSeatingTest.)
        $this->flushSession();
        $this->order([$this->line($a, 1)])->assertOk()->assertJsonPath('order', $order->number());
        $this->assertSame(1, Order::where('restaurant_table_id', $this->table->id)->count());
    }

    public function test_unavailable_or_foreign_items_are_rejected(): void
    {
        $out = $this->item('Mutton Rogan Josh'); // seeded out of stock
        $this->order([$this->line($out, 1)])->assertStatus(422)->assertJsonFragment(['ok' => false]);

        $foreign = $this->cafe->menuItems()->first();
        $this->order([['type' => 'menu', 'id' => $foreign->id, 'qty' => 1]])->assertStatus(422);

        $tomorrow = $this->spice->dailyMenuItems()->whereDate('menu_date', '>', $this->spice->today())->first();
        if ($tomorrow) {
            $this->order([['type' => 'daily', 'id' => $tomorrow->id, 'qty' => 1]])->assertStatus(422);
        }

        $this->order([['type' => 'menu', 'id' => $this->someItems()[0]->id, 'qty' => 999]])->assertStatus(422);
        $this->assertSame(0, Order::where('restaurant_table_id', $this->table->id)->count());
    }

    public function test_no_orders_when_ordering_is_off_or_restaurant_closed(): void
    {
        $this->actingAs($this->owner)->putJson(route('owner.orders.settings'), ['accepts_qr_orders' => 0])->assertOk();
        auth()->guard('web')->logout();
        $this->order([$this->line($this->someItems()[0], 1)])->assertStatus(422);
        $this->get(route('qr.menu', $this->table->qr_token))->assertOk()->assertSee('turned off');

        $this->spice->profile->update(['accepts_qr_orders' => true, 'is_open' => false]);
        $this->order([$this->line($this->someItems()[0], 1)])->assertStatus(422);
    }

    public function test_owner_completes_order_cash_books_earnings_once(): void
    {
        $this->order([$this->line($this->someItems()[0], 2)])->assertOk();
        $order = Order::latest('id')->first();
        $this->actingAs($this->owner);

        // Can't bill without a payment method; "new" orders can still be billed via service rules
        $this->postJson(route('owner.orders.complete', $order), [])->assertStatus(422);
        $this->postJson(route('owner.orders.action', $order), ['action' => 'serve'])->assertOk();
        $this->postJson(route('owner.orders.complete', $order), ['payment_method' => 'cash'])->assertOk()->assertJsonStructure(['bill_url']);

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertDatabaseHas('earnings_records', ['id' => $order->earnings_record_id, 'entry_type' => 'direct_sale', 'payment_method' => 'cash', 'amount' => $order->total]);

        $this->postJson(route('owner.orders.complete', $order), ['payment_method' => 'cash'])->assertStatus(422);
        $this->postJson(route('owner.orders.action', $order), ['action' => 'cancel', 'reason' => 'x'])->assertStatus(422);
        $this->assertSame(1, \App\Models\EarningsRecord::where('description', 'like', 'Order '.$order->number().'%')->count());

        $this->get(route('owner.orders.bill', $order))->assertOk()->assertSee('TOTAL');
        $this->get(route('owner.orders.index', ['tab' => 'completed']))->assertOk()->assertSee($order->number());
    }

    public function test_owner_completes_order_on_khata_as_credit(): void
    {
        $this->order([$this->line($this->someItems()[0], 1)])->assertOk();
        $order = Order::latest('id')->first();
        $rahul = KhataAccount::whereHas('customer', fn ($q) => $q->where('mobile', '9822012345'))->first();
        $before = (float) $rahul->balance;

        $this->actingAs($this->owner)->postJson(route('owner.orders.complete', $order), ['payment_method' => 'khata'])->assertStatus(422);
        $this->postJson(route('owner.orders.complete', $order), ['payment_method' => 'khata', 'khata_mobile' => '9822012345'])->assertOk();

        $this->assertEquals($before + (float) $order->total, (float) $rahul->fresh()->balance);
        $this->assertNull($order->fresh()->earnings_record_id);
        $this->assertDatabaseHas('earnings_records', ['khata_transaction_id' => $order->fresh()->khata_transaction_id, 'entry_type' => 'khata_sale', 'is_received' => false]);
    }

    public function test_remove_item_and_cancel(): void
    {
        [$a, $b] = $this->someItems();
        $this->order([$this->line($a, 1), $this->line($b, 1)])->assertOk();
        $order = Order::latest('id')->first();
        [$first, $second] = $order->items->all();

        $this->actingAs($this->owner)->deleteJson(route('owner.orders.items.destroy', [$order, $first]))->assertOk();
        $this->assertEquals((float) $second->line_total, (float) $order->fresh()->total);
        $this->deleteJson(route('owner.orders.items.destroy', [$order, $second]))->assertStatus(422); // last item

        $this->postJson(route('owner.orders.action', $order), ['action' => 'cancel'])->assertStatus(422); // reason required
        $this->postJson(route('owner.orders.action', $order), ['action' => 'cancel', 'reason' => 'Kitchen closed'])->assertOk();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_tenant_isolation_and_customer_privacy(): void
    {
        $this->order([$this->line($this->someItems()[0], 1)])->assertOk();
        $order = Order::latest('id')->first();
        $item = $order->items->first();

        // Another restaurant's owner
        $this->actingAs($this->cafeOwner);
        $this->postJson(route('owner.orders.action', $order), ['action' => 'accept'])->assertNotFound();
        $this->postJson(route('owner.orders.complete', $order), ['payment_method' => 'cash'])->assertNotFound();
        $this->get(route('owner.orders.bill', $order))->assertNotFound();
        $this->getJson(route('owner.orders.poll'))->assertJsonCount(0, 'alerts');

        // Item must belong to the order in the URL
        $other = Order::forRestaurant($this->spice)->where('id', '!=', $order->id)->open()->first();
        $this->actingAs($this->owner)->deleteJson(route('owner.orders.items.destroy', [$other, $item]))->assertNotFound();

        // Another customer (new session) cannot see this order
        auth()->guard('web')->logout();
        $this->flushSession();
        $this->get(route('qr.order', $this->table->qr_token))->assertRedirect(route('qr.menu', $this->table->qr_token));
        $this->getJson(route('qr.order.status', $this->table->qr_token))->assertNotFound();
    }

    public function test_orders_page_and_layout_render(): void
    {
        $this->actingAs($this->owner)->get(route('owner.orders.index'))->assertOk()
            ->assertSee('Table orders')->assertSee('order-alerts.js', false)->assertSee('Walk-in family');
        $this->get(route('owner.orders.board', ['tab' => 'completed']))->assertOk()->assertSee('Sneha');
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('data-orders-count', false);
    }
}
