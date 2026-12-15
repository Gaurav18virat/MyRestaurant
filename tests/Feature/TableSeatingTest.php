<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

/** Family tables (whole table, one group bill) vs public tables (seat by seat, own bill each). */
class TableSeatingTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-09 13:00', 'Asia/Kolkata'));
        $this->seedDemo();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function tableNo(string $n): RestaurantTable
    {
        return $this->spice->tables()->where('table_number', $n)->firstOrFail();
    }

    /** Order one item as a brand-new phone (fresh session) unless $samePhone. */
    private function orderAt(RestaurantTable $t, bool $samePhone = false)
    {
        if (! $samePhone) {
            $this->flushSession();
        }
        $item = $this->spice->menuItems()->where('is_available', true)->orderBy('id')->first();

        return $this->postJson(route('qr.order.place', $t->qr_token), ['items' => [['type' => 'menu', 'id' => $item->id, 'qty' => 1]]]);
    }

    public function test_public_table_books_seat_by_seat_and_frees_a_seat_when_its_bill_is_paid(): void
    {
        $t = $this->tableNo('5'); // public, 4 seats
        $this->assertTrue($t->isShared());

        foreach ([1, 2, 3, 4] as $seat) {
            $this->orderAt($t)->assertOk();
            $this->assertSame($seat, Order::latest('id')->first()->seat_number);
        }
        $this->assertSame(4, Order::open()->where('restaurant_table_id', $t->id)->count()); // 4 separate bills
        $this->assertSame('occupied', $t->fresh()->status);

        // 5th person: no seat
        $this->orderAt($t)->assertStatus(422)->assertJsonFragment(['ok' => false]);
        $this->get(route('qr.table', $t->qr_token))->assertSee('seats at this public table are taken');

        // Seat 2 pays → that chair is free again, the other 3 keep eating
        $seat2 = Order::where('restaurant_table_id', $t->id)->where('seat_number', 2)->first();
        $this->actingAs($this->owner)->postJson(route('owner.orders.complete', $seat2), ['payment_method' => 'cash'])->assertOk();
        $this->assertSame('available', $t->fresh()->status);
        $this->assertSame(1, $t->fresh()->seatsFree());
        auth()->guard('web')->logout();

        $this->orderAt($t)->assertOk();
        $this->assertSame(2, Order::latest('id')->first()->seat_number); // the freed seat is reused
        $this->assertSame('occupied', $t->fresh()->status);

        // The owner poll labels the seat
        $this->actingAs($this->owner)->getJson(route('owner.orders.poll'))->assertJsonFragment(['table' => 'Table 5 · Seat 2']);
    }

    /** Order as a new phone for a group of $guests persons. */
    private function groupOrderAt(RestaurantTable $t, int $guests)
    {
        $this->flushSession();
        $item = $this->spice->menuItems()->where('is_available', true)->orderBy('id')->first();

        return $this->postJson(route('qr.order.place', $t->qr_token), ['items' => [['type' => 'menu', 'id' => $item->id, 'qty' => 1]], 'guests' => $guests]);
    }

    public function test_group_on_public_table_takes_that_many_seats_with_one_bill(): void
    {
        $t = $this->tableNo('5'); // 4 seats

        $this->groupOrderAt($t, 2)->assertOk();
        $a = Order::latest('id')->first();
        $this->assertSame([1, 2], $a->seatList());
        $this->assertSame(2, $a->guests);
        $this->assertSame('Table 5 · Seats 1, 2', $a->tableLabel());
        $this->assertSame(2, $t->fresh()->seatsFree());

        $this->groupOrderAt($t, 3)->assertStatus(422)->assertJsonFragment(['ok' => false]); // only 2 free
        $this->groupOrderAt($t, 2)->assertOk();
        $this->assertSame([3, 4], Order::latest('id')->first()->seatList());
        $this->assertSame('occupied', $t->fresh()->status);
        $this->groupOrderAt($t, 1)->assertStatus(422);

        // The group of 2 pays → both their chairs are free
        $this->actingAs($this->owner)->postJson(route('owner.orders.complete', $a), ['payment_method' => 'cash'])->assertOk();
        $this->assertSame(2, $t->fresh()->seatsFree());
        $this->assertSame('available', $t->fresh()->status);
        $this->getJson(route('owner.orders.poll'))->assertJsonFragment(['customer' => '2 persons']);
    }

    private function pickSeats(RestaurantTable $t, array $seats)
    {
        $this->flushSession();
        $item = $this->spice->menuItems()->where('is_available', true)->orderBy('id')->first();

        return $this->postJson(route('qr.order.place', $t->qr_token), ['items' => [['type' => 'menu', 'id' => $item->id, 'qty' => 1]], 'seats' => $seats]);
    }

    public function test_customer_picks_exact_seats_and_sees_the_seat_map(): void
    {
        $t = $this->tableNo('5'); // 4 seats

        $this->pickSeats($t, [3])->assertOk();
        $this->assertSame([3], Order::latest('id')->first()->seatList());

        // Same seat by another phone → refused with a clear message
        $this->pickSeats($t, [3])->assertStatus(422)->assertJsonFragment(['message' => 'Seat 3 was just taken by someone else. Please choose another seat.']);
        $this->pickSeats($t, [9])->assertStatus(422); // no such seat

        $this->pickSeats($t, [4, 1])->assertOk();
        $o = Order::latest('id')->first();
        $this->assertSame([1, 4], $o->seatList());
        $this->assertSame(2, $o->guests);
        $this->assertSame('Table 5 · Seats 1, 4', $o->tableLabel());

        // Live seat map JSON: this phone sees its own seats as "mine"
        $this->getJson(route('qr.seats', $t->qr_token))->assertOk()
            ->assertJson(['capacity' => 4, 'mine' => [1, 4], 'taken' => [3], 'free' => 1]);

        // QR page draws every seat with its number and state
        $html = $this->get(route('qr.table', $t->qr_token))->assertOk()->assertSee('data-seat-map', false)->getContent();
        $this->assertMatchesRegularExpression('/class="seat mine" data-seat="1"/', $html);
        $this->assertMatchesRegularExpression('/class="seat taken" data-seat="3"/', $html);
        $this->assertMatchesRegularExpression('/class="seat free" data-seat="2"/', $html);

        // Menu page of a new phone: seat picker with seat 2 as the only free (clickable) seat
        $this->flushSession();
        $menu = $this->get(route('qr.menu', $t->qr_token))->assertOk()->assertSee('Choose your seat')->getContent();
        $this->assertSame(1, preg_match_all('/class="seat free" data-seat="\d+"/', $menu));
        $this->assertStringContainsString('class="seat free" data-seat="2"', $menu);
    }

    public function test_family_table_records_persons_and_rejects_more_than_capacity(): void
    {
        $t = $this->tableNo('3'); // family, 6 seats
        $this->groupOrderAt($t, 7)->assertStatus(422);
        $this->groupOrderAt($t, 5)->assertOk();
        $o = Order::latest('id')->first();
        $this->assertSame(5, $o->guests);
        $this->assertSame([], $o->seatList());
        $this->assertSame('Table 3', $o->tableLabel());
        $this->get(route('qr.order', $t->qr_token))->assertSee('5 persons');
    }

    public function test_menu_page_has_search_and_persons_picker(): void
    {
        // Family table → "How many persons?" up to capacity
        $f = $this->tableNo('1');
        $this->get(route('qr.menu', $f->qr_token))->assertOk()
            ->assertSee('How many persons?')->assertSee('data-guests="'.$f->capacity.'"', false)
            ->assertDontSee('data-guests="'.($f->capacity + 1).'"', false);

        // Public table → seat picker with numbered seats
        $t = $this->tableNo('5');
        $this->get(route('qr.menu', $t->qr_token))->assertOk()
            ->assertSee('id="menuSearch"', false)->assertSee('id="vegOnly"', false)
            ->assertSee('Choose your seat')->assertSee('data-seat="4"', false)->assertDontSee('data-seat="5"', false)
            ->assertSee('data-search="', false);

        // After this phone has ordered, it isn't asked again
        $this->groupOrderAt($t, 1)->assertOk();
        $this->get(route('qr.menu', $t->qr_token))->assertDontSee('id="guestModal"', false);
    }

    public function test_public_table_cannot_be_reserved_as_a_whole(): void
    {
        $t = $this->tableNo('5');
        $this->postJson(route('qr.reserve', $t->qr_token), ['customer_name' => 'X'])->assertStatus(409);
        $this->get(route('qr.table', $t->qr_token))->assertOk()->assertSee('4 of 4 seats free')->assertDontSee('Reserve this table');
    }

    public function test_family_table_is_one_group_order_and_whole_table_frees_after_bill(): void
    {
        $t = $this->tableNo('3'); // family
        $this->orderAt($t)->assertOk();
        $order = Order::latest('id')->first();
        $this->assertNull($order->seat_number);
        $this->assertSame('occupied', $t->fresh()->status);
        $this->assertSame('occupied', $t->fresh()->activeReservation->status);

        // Another family member's phone joins the same order (one bill)
        $this->flushSession();
        $this->get(route('qr.menu', $t->qr_token))->assertSee('Family table · order '.$order->number());
        $this->orderAt($t, samePhone: true)->assertOk()->assertJsonPath('order', $order->number());
        $this->assertSame(1, Order::where('restaurant_table_id', $t->id)->count());
        $this->assertSame(2, $order->fresh()->rounds);
        $this->get(route('qr.order', $t->qr_token))->assertOk()->assertSee($order->number()); // the joined phone can follow it

        // Bill completed → whole table free for the next group
        $this->actingAs($this->owner)->postJson(route('owner.orders.complete', $order), ['payment_method' => 'digital'])->assertOk();
        $t->refresh();
        $this->assertSame('available', $t->status);
        $this->assertNull($t->activeReservation);
    }

    public function test_cancelled_family_order_also_frees_the_table(): void
    {
        $t = $this->tableNo('3');
        $this->orderAt($t)->assertOk();
        $order = Order::latest('id')->first();
        $this->actingAs($this->owner)->postJson(route('owner.orders.action', $order), ['action' => 'cancel', 'reason' => 'Left'])->assertOk();
        $this->assertSame('available', $t->fresh()->status);
    }

    public function test_owner_theme_change_shows_on_public_and_table_qr_pages(): void
    {
        $this->actingAs($this->owner)->put(route('owner.theme.update'), [
            'primary_color' => '#123abc', 'secondary_color' => '#222222', 'background_color' => '#fafafa',
            'text_color' => '#111111', 'button_color' => '#0a7d33', 'font_family' => 'Poppins',
            'card_style' => 'rounded', 'header_style' => 'cover', 'mode' => 'dark',
        ])->assertSessionHasNoErrors();
        auth()->guard('web')->logout();

        $t = $this->tableNo('3');
        foreach ([route('restaurant.show', 'spice-garden'), route('qr.table', $t->qr_token), route('qr.menu', $t->qr_token)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('--rt-primary:#123abc', false)
                ->assertSee('--rt-button:#0a7d33', false)
                ->assertSee('rt-page', false)
                ->assertSee('family=Poppins', false);
        }
    }

    public function test_owner_creates_public_table_and_cannot_switch_mode_with_open_orders(): void
    {
        $this->actingAs($this->owner)->post(route('owner.tables.store'), [
            'table_number' => '20', 'capacity' => 4, 'table_type' => 'standard', 'seating' => 'shared',
        ])->assertSessionHasNoErrors();
        $t = $this->tableNo('20');
        $this->assertTrue($t->isShared());

        $this->post(route('owner.tables.store'), ['table_number' => '21', 'capacity' => 4, 'table_type' => 'standard', 'seating' => 'vip'])
            ->assertSessionHasErrors('seating');

        auth()->guard('web')->logout();
        $this->orderAt($t)->assertOk();
        $this->actingAs($this->owner)->put(route('owner.tables.update', $t), [
            'table_number' => '20', 'capacity' => 4, 'table_type' => 'standard', 'seating' => 'family',
        ])->assertSessionHas('error');
        $this->assertTrue($t->fresh()->isShared());

        $this->get(route('owner.tables.index'))->assertOk()->assertSee('1/4')->assertSee('Public');
    }
}
