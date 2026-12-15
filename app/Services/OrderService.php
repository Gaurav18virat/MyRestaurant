<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\DailyMenuItem;
use App\Models\EarningsRecord;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Table-QR ordering.
 *
 * Rules:
 *  - Prices always come from the database, never from the browser.
 *  - Only items that are available right now can be ordered (daily items only for today's date).
 *  - A customer device can keep adding items to its open order; each confirmation is a new round,
 *    which makes the owner's panel ring until the kitchen acknowledges it.
 *  - Completing an order books the money exactly once: a direct sale (cash/digital, received) or a
 *    Khata purchase (credit, NOT received).
 */
class OrderService
{
    public const MAX_QTY = 20;
    public const MAX_LINES = 40;

    public function __construct(
        private OpeningHoursService $hours,
        private KhataService $khata,
        private TableReservationService $tables,
    ) {
    }

    /** @return array{ok: bool, reason: ?string} */
    public function availability(Restaurant $restaurant): array
    {
        if (! $restaurant->isPubliclyVisible()) {
            return ['ok' => false, 'reason' => 'This restaurant is not available.'];
        }
        if (! $restaurant->profile->accepts_qr_orders) {
            return ['ok' => false, 'reason' => 'Ordering from the table is turned off right now. Please ask the staff to take your order.'];
        }
        $status = $this->hours->status($restaurant);
        if (! $status['is_open']) {
            return ['ok' => false, 'reason' => 'The restaurant is closed right now'.($status['detail'] ? ' · '.$status['detail'] : '').'.'];
        }

        return ['ok' => true, 'reason' => null];
    }

    /** Today's specials (grouped by meal) and the regular menu (grouped by category). */
    public function menu(Restaurant $restaurant): array
    {
        $daily = DailyMenuItem::forRestaurant($restaurant)->visibleOn($restaurant->today())
            ->orderBy('name')->get()->groupBy('meal_type');

        $categories = $restaurant->menuCategories()->pluck('name')->push('Other')->flip();
        $regular = $restaurant->menuItems()->with('category')->orderBy('sort_order')->orderBy('name')->get()
            ->groupBy(fn ($i) => $i->category?->name ?? 'Other')
            ->sortBy(fn ($items, $name) => $categories[$name] ?? 999);

        return ['daily' => $daily, 'regular' => $regular];
    }

    public static function priceOf(MenuItem|DailyMenuItem $item): float
    {
        if ($item instanceof DailyMenuItem) {
            return (float) $item->price;
        }

        return (float) ($item->hasSpecialPrice() ? $item->special_price : $item->regular_price);
    }

    /**
     * Place a new order, or add a round of items to an open order.
     *
     *  family table: every phone at the table adds to the table's single open order (one bill for the group).
     *  shared table: each phone is its own order holding $guests seats (a group of 2 → 2 seats, one bill);
     *                refused when not enough seats are free.
     *
     * @param  array<int, array{type: string, id: int, qty: int}>  $lines
     * @param  int  $guests  persons eating (asked after scanning); only used when a new order starts
     * @param  int[]|null  $pickedSeats  public table: the exact seat numbers the customer tapped (overrides $guests)
     */
    public function place(RestaurantTable $table, array $lines, string $deviceKey, ?string $customerName = null, ?string $note = null, int $guests = 1, ?array $pickedSeats = null): Order
    {
        $pickedSeats = $pickedSeats ? array_values(array_unique(array_map('intval', $pickedSeats))) : [];
        $guests = $pickedSeats ? count($pickedSeats) : max(1, $guests);
        $restaurant = $table->restaurant;
        $check = $this->availability($restaurant);
        if (! $check['ok']) {
            throw new OrderException($check['reason']);
        }

        $wanted = $this->normaliseLines($lines);

        return DB::transaction(function () use ($table, $restaurant, $wanted, $deviceKey, $customerName, $note, $guests, $pickedSeats) {
            // Lock order: restaurant (order numbering) → table (seats) → order.
            Restaurant::whereKey($restaurant->id)->lockForUpdate()->first();
            $table = RestaurantTable::whereKey($table->id)->lockForUpdate()->firstOrFail();

            $priced = $this->priceLines($restaurant, $wanted);
            $now = now();

            $order = Order::forRestaurant($restaurant)->open()
                ->where('restaurant_table_id', $table->id)
                ->when($table->isShared(), fn ($q) => $q->where('device_key', $deviceKey))
                ->lockForUpdate()->latest('id')->first();

            $seats = [];
            if (! $order) {
                if ($table->isShared()) {
                    $free = $table->capacity - $table->seatsTaken();
                    if ($free <= 0) {
                        throw new OrderException('All '.$table->capacity.' seats at Table '.$table->table_number.' are taken right now. Please ask the staff for another seat.');
                    }
                    if ($guests > $free) {
                        throw new OrderException('Only '.$free.' '.($free === 1 ? 'seat is' : 'seats are').' free at Table '.$table->table_number.' right now. Please choose '.$free.' or fewer persons, or ask the staff for another table.');
                    }
                    $taken = $table->takenSeatNumbers();
                    if ($pickedSeats) {
                        // Checked again here, under the table lock: two phones can't get the same chair.
                        foreach ($pickedSeats as $n) {
                            if ($n < 1 || $n > $table->capacity) {
                                throw new OrderException('Table '.$table->table_number.' has seats 1 to '.$table->capacity.'.');
                            }
                        }
                        $clash = array_values(array_intersect($pickedSeats, $taken));
                        if ($clash) {
                            throw new OrderException((count($clash) > 1 ? 'Seats '.implode(', ', $clash).' were' : 'Seat '.$clash[0].' was').' just taken by someone else. Please choose another seat.');
                        }
                        sort($pickedSeats);
                        $seats = $pickedSeats;
                    } else {
                        $seats = collect(range(1, $table->capacity))->reject(fn ($n) => in_array($n, $taken, true))->take($guests)->values()->all();
                    }
                } elseif ($guests > $table->capacity) {
                    throw new OrderException('Table '.$table->table_number.' seats up to '.$table->capacity.' persons. Please ask the staff for a bigger table.');
                }
            }

            if ($order) {
                $round = $order->rounds + 1;
                $order->fill([
                    'rounds' => $round,
                    'last_items_at' => $now,
                    // Served table ordered more: back to the kitchen.
                    'status' => $order->status === 'served' ? 'preparing' : $order->status,
                    'customer_name' => $order->customer_name ?: $customerName,
                    'note' => $note ? trim(($order->note ? $order->note.' | ' : '').$note) : $order->note,
                ]);
            } else {
                $round = 1;
                $today = $restaurant->today();
                $order = new Order([
                    'restaurant_id' => $restaurant->id,
                    'restaurant_table_id' => $table->id,
                    'seat_number' => $seats[0] ?? null,
                    'seats' => $seats ? implode(',', $seats) : null,
                    'guests' => $guests,
                    'order_date' => $today,
                    'daily_number' => (int) Order::forRestaurant($restaurant)->whereDate('order_date', $today)->max('daily_number') + 1,
                    'customer_name' => $customerName,
                    'device_key' => $deviceKey,
                    'status' => 'new',
                    'rounds' => 1,
                    'seen_rounds' => 0,
                    'note' => $note,
                    'last_items_at' => $now,
                ]);
            }
            $order->save();

            foreach ($priced as $line) {
                OrderItem::create($line + ['order_id' => $order->id, 'restaurant_id' => $restaurant->id, 'round' => $round]);
            }

            $this->tables->syncWithOrders($table, $order->customer_name);

            return $this->recalculate($order);
        });
    }

    // ------------------------------------------------------------------ owner actions

    public function accept(Order $order, User $by): Order
    {
        return $this->transition($order, function (Order $o) use ($by) {
            if ($o->status === 'new') {
                $o->status = 'preparing';
                $o->accepted_at = now();
            }
            $o->seen_rounds = $o->rounds;
            $o->handled_by = $by->id;
        });
    }

    public function serve(Order $order, User $by): Order
    {
        return $this->transition($order, function (Order $o) use ($by) {
            $o->status = 'served';
            $o->served_at = now();
            $o->accepted_at ??= now();
            $o->seen_rounds = $o->rounds;
            $o->handled_by = $by->id;
        });
    }

    public function cancel(Order $order, string $reason, User $by): Order
    {
        $order = $this->transition($order, function (Order $o) use ($reason, $by) {
            $o->status = 'cancelled';
            $o->cancelled_at = now();
            $o->cancel_reason = $reason;
            $o->seen_rounds = $o->rounds;
            $o->handled_by = $by->id;
        });
        AuditLogger::log('order.cancelled', $order, [], ['number' => $order->number(), 'reason' => $reason, 'total' => $order->total]);
        $this->freeSeat($order);

        return $order;
    }

    public function removeItem(Order $order, OrderItem $item): Order
    {
        return DB::transaction(function () use ($order, $item) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->isOpen()) {
                throw new OrderException('This order is already '.strtolower($order->statusLabel()).'.');
            }
            if ($order->items()->count() <= 1) {
                throw new OrderException('This is the last item. Cancel the order instead.');
            }
            AuditLogger::log('order.item_removed', $order, ['item' => $item->name, 'qty' => $item->quantity, 'amount' => $item->line_total]);
            $item->delete();

            return $this->recalculate($order);
        });
    }

    /**
     * Close the bill. Books the money once:
     *  cash / digital → direct sale (received)
     *  khata          → Khata purchase on the customer's account (credit, not received)
     */
    public function complete(Order $order, string $method, User $by, ?string $khataName = null, ?string $khataMobile = null): Order
    {
        if (! array_key_exists($method, Order::PAYMENT_METHODS)) {
            throw new OrderException('Choose how the bill was paid.');
        }

        return DB::transaction(function () use ($order, $method, $by, $khataName, $khataMobile) {
            $this->lockTableOf($order);
            $order = Order::whereKey($order->id)->lockForUpdate()->with('restaurantTable', 'restaurant')->firstOrFail();
            if (! $order->isOpen()) {
                throw new OrderException('This order is already '.strtolower($order->statusLabel()).'.');
            }
            $this->recalculate($order);
            if ((float) $order->total <= 0) {
                throw new OrderException('This order has no items.');
            }

            $restaurant = $order->restaurant;
            $description = 'Order '.$order->number().' · '.$order->tableLabel();

            if ($method === 'khata') {
                if (! $khataMobile) {
                    throw new OrderException('Enter the customer\'s mobile number for Khata.');
                }
                try {
                    $account = $this->khata->openAccount($restaurant, $khataName ?: ($order->customer_name ?: 'Customer'), $khataMobile);
                } catch (\InvalidArgumentException $e) {
                    throw new OrderException($e->getMessage());
                }
                $txn = $this->khata->addPurchase($account, [
                    'transaction_date' => $restaurant->today(),
                    'description' => $description,
                    'amount' => $order->total,
                    'amount_paid' => 0,
                ], $by);
                $order->khata_account_id = $account->id;
                $order->khata_transaction_id = $txn->id;
            } else {
                $record = EarningsRecord::create([
                    'restaurant_id' => $restaurant->id,
                    'entry_type' => 'direct_sale',
                    'payment_method' => $method,
                    'is_received' => true,
                    'amount' => $order->total,
                    'record_date' => $restaurant->today(),
                    'description' => $description,
                    'created_by' => $by->id,
                ]);
                $order->earnings_record_id = $record->id;
            }

            $order->fill([
                'status' => 'completed',
                'payment_method' => $method,
                'completed_at' => now(),
                'seen_rounds' => $order->rounds,
                'handled_by' => $by->id,
            ])->save();

            AuditLogger::log('order.completed', $order, [], ['number' => $order->number(), 'total' => $order->total, 'method' => $method]);

            // Bill done: shared → this seat is free; family → whole table free (if no other open order).
            $this->freeSeat($order);

            return $order;
        });
    }

    // ------------------------------------------------------------------ helpers

    public function recalculate(Order $order): Order
    {
        $order->total = round((float) $order->items()->sum('line_total'), 2);
        $order->save();

        return $order->fresh(['items', 'restaurantTable']);
    }

    /** Re-sync the table after an order closed (completed / cancelled). */
    private function freeSeat(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if ($table = $this->lockTableOf($order)) {
                $this->tables->syncWithOrders($table);
            }
        });
    }

    /** Lock the order's table first (same lock order as place()) to avoid deadlocks. */
    private function lockTableOf(Order $order): ?RestaurantTable
    {
        return $order->restaurant_table_id
            ? RestaurantTable::withTrashed()->whereKey($order->restaurant_table_id)->lockForUpdate()->first()
            : null;
    }

    private function transition(Order $order, callable $change): Order
    {
        return DB::transaction(function () use ($order, $change) {
            $this->lockTableOf($order);
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->isOpen()) {
                throw new OrderException('This order is already '.strtolower($order->statusLabel()).'.');
            }
            $change($order);
            $order->save();

            return $order->fresh(['items', 'restaurantTable']);
        });
    }

    /** Merge duplicates and validate shape/quantities. */
    private function normaliseLines(array $lines): Collection
    {
        $merged = [];
        foreach ($lines as $line) {
            $type = $line['type'] ?? null;
            $id = (int) ($line['id'] ?? 0);
            $qty = (int) ($line['qty'] ?? 0);
            if (! in_array($type, ['menu', 'daily'], true) || $id <= 0 || $qty <= 0) {
                continue;
            }
            $key = $type.':'.$id;
            $merged[$key] = ['type' => $type, 'id' => $id, 'qty' => min(self::MAX_QTY, ($merged[$key]['qty'] ?? 0) + $qty)];
        }

        if (! $merged) {
            throw new OrderException('Your cart is empty. Add at least one item.');
        }
        if (count($merged) > self::MAX_LINES) {
            throw new OrderException('Too many different items in one order.');
        }

        return collect(array_values($merged));
    }

    /** Look the items up in this restaurant's menu and price them server-side. */
    private function priceLines(Restaurant $restaurant, Collection $wanted): array
    {
        $menu = MenuItem::forRestaurant($restaurant)->whereIn('id', $wanted->where('type', 'menu')->pluck('id'))->get()->keyBy('id');
        $daily = DailyMenuItem::forRestaurant($restaurant)->visibleOn($restaurant->today())
            ->whereIn('id', $wanted->where('type', 'daily')->pluck('id'))->get()->keyBy('id');

        $unavailable = [];
        $lines = [];
        foreach ($wanted as $w) {
            $item = $w['type'] === 'menu' ? $menu->get($w['id']) : $daily->get($w['id']);
            if (! $item || ! $item->is_available) {
                $unavailable[] = $item?->name ?? 'an item';
                continue;
            }
            $price = self::priceOf($item);
            $lines[] = [
                'menu_item_id' => $w['type'] === 'menu' ? $item->id : null,
                'daily_menu_item_id' => $w['type'] === 'daily' ? $item->id : null,
                'name' => $item->name,
                'is_veg' => (bool) $item->is_veg,
                'unit_price' => $price,
                'quantity' => $w['qty'],
                'line_total' => round($price * $w['qty'], 2),
            ];
        }

        if ($unavailable) {
            throw new OrderException('Sorry, '.implode(', ', array_unique($unavailable)).(count($unavailable) > 1 ? ' are' : ' is').' no longer available. Please remove it from your cart.');
        }

        return $lines;
    }
}
