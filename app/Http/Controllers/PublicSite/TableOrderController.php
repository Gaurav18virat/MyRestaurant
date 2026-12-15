<?php

namespace App\Http\Controllers\PublicSite;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Customer side of table-QR ordering. No login: the order is tied to this browser session. */
class TableOrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function menu(Request $request, string $token)
    {
        $table = $this->findTable($token);
        $restaurant = $table->restaurant;
        $mine = $this->myOpenOrder($request, $table);
        $availability = $this->orders->availability($restaurant);

        // Public table with every seat taken (and this phone has no seat yet).
        if ($availability['ok'] && $table->isShared() && ! $mine && $table->seatsFree() === 0) {
            $availability = ['ok' => false, 'reason' => 'All '.$table->capacity.' seats at this public table are taken right now. Please ask the staff for another seat.'];
        }

        return view('public.order-menu', [
            'table' => $table,
            'restaurant' => $restaurant,
            'menu' => $this->orders->menu($restaurant),
            'availability' => $availability,
            'openOrder' => $mine,
            // Family table: another phone of the group already started the table's order.
            'groupOrder' => ! $mine && ! $table->isShared() ? $table->openOrders()->latest('id')->first() : null,
        ]);
    }

    public function place(Request $request, string $token)
    {
        $table = $this->findTable($token);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:'.OrderService::MAX_LINES],
            'items.*.type' => ['required', 'in:menu,daily'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:'.OrderService::MAX_QTY],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:200'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:'.max(1, $table->capacity)],
            'seats' => ['nullable', 'array', 'max:'.max(1, $table->capacity)],
            'seats.*' => ['integer', 'min:1', 'max:'.max(1, $table->capacity)],
        ], ['guests.max' => 'Table '.$table->table_number.' seats up to '.$table->capacity.' persons.']);

        try {
            $order = $this->orders->place(
                $table,
                $data['items'],
                $this->deviceKey($request),
                isset($data['customer_name']) ? trim(strip_tags($data['customer_name'])) ?: null : null,
                isset($data['note']) ? trim(strip_tags($data['note'])) ?: null : null,
                (int) ($data['guests'] ?? 1),
                $table->isShared() ? ($data['seats'] ?? null) : null,
            );
        } catch (OrderException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        // Remember on this phone which orders it took part in (family tables share one order).
        $request->session()->put('my_orders', collect($request->session()->get('my_orders', []))->push($order->id)->unique()->take(-20)->values()->all());

        return response()->json([
            'ok' => true,
            'message' => $order->rounds > 1 ? 'Items added to your order '.$order->number().'!' : 'Order '.$order->number().' placed!',
            'order' => $order->number(),
            'redirect' => route('qr.order', $token),
        ]);
    }

    /** Live seat map of a public table (which seat numbers are free right now). */
    public function seats(Request $request, string $token)
    {
        $table = $this->findTable($token);
        $taken = $table->takenSeatNumbers();
        $mine = $this->myOpenOrder($request, $table)?->seatList() ?? [];

        return response()->json([
            'capacity' => $table->capacity,
            'taken' => array_values(array_diff($taken, $mine)),
            'mine' => $mine,
            'free' => $table->seatsFree(),
        ])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $token)
    {
        $table = $this->findTable($token);
        $order = $this->myLatestOrder($request, $table);
        if (! $order) {
            return redirect()->route('qr.menu', $token);
        }

        return view('public.order-status', [
            'table' => $table,
            'restaurant' => $table->restaurant,
            'order' => $order->load('items'),
        ]);
    }

    public function status(Request $request, string $token)
    {
        $table = $this->findTable($token);
        $order = $this->myLatestOrder($request, $table);
        abort_unless($order, 404);

        return response()->json([
            'status' => $order->status,
            'label' => $order->statusLabel(),
            'sig' => $order->status.'|'.$order->rounds.'|'.$order->total.'|'.$order->updated_at?->timestamp,
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function findTable(string $token): RestaurantTable
    {
        $table = RestaurantTable::where('qr_token', $token)->with('restaurant.profile')->first();
        abort_unless($table && $table->restaurant && $table->restaurant->isPubliclyVisible(), 404);

        return $table;
    }

    /** Random per-browser key: the only thing that ties a customer to their order. */
    private function deviceKey(Request $request): string
    {
        $key = $request->session()->get('order_device_key');
        if (! $key) {
            $key = Str::random(40);
            $request->session()->put('order_device_key', $key);
        }

        return $key;
    }

    /** Orders this phone created or added items to (family members share one order). */
    private function mine(Request $request, RestaurantTable $table)
    {
        $key = $request->session()->get('order_device_key');
        $ids = (array) $request->session()->get('my_orders', []);

        return Order::where('restaurant_table_id', $table->id)
            ->where(fn ($q) => $q->when($key, fn ($w) => $w->where('device_key', $key))->orWhereIn('id', $ids ?: [0]));
    }

    private function myOpenOrder(Request $request, RestaurantTable $table): ?Order
    {
        return $this->mine($request, $table)->open()->latest('id')->first();
    }

    /** Open order first; otherwise the latest one from today (to show "completed" / "cancelled"). */
    private function myLatestOrder(Request $request, RestaurantTable $table): ?Order
    {
        return $this->myOpenOrder($request, $table)
            ?? $this->mine($request, $table)->whereDate('order_date', $table->restaurant->today())->latest('id')->first();
    }
}
