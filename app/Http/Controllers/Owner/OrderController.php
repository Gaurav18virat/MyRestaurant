<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owner side of table-QR ordering: live board, kitchen status, billing. */
class OrderController extends OwnerController
{
    public const TABS = ['active' => 'Active', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant();
        $tab = $this->tab($request);
        $today = $restaurant->today();

        return view('owner.orders.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'orders' => $this->query($tab)->get(),
            'counts' => [
                'active' => Order::forRestaurant($restaurant)->open()->count(),
                'completed' => Order::forRestaurant($restaurant)->where('status', 'completed')->whereDate('order_date', $today)->count(),
                'cancelled' => Order::forRestaurant($restaurant)->where('status', 'cancelled')->whereDate('order_date', $today)->count(),
            ],
            'todayTotal' => (float) Order::forRestaurant($restaurant)->where('status', 'completed')->whereDate('order_date', $today)->sum('total'),
            'accepting' => (bool) $restaurant->profile->accepts_qr_orders,
        ]);
    }

    /** Board HTML only — refreshed by the page when the poll signature changes. */
    public function board(Request $request)
    {
        $tab = $this->tab($request);

        return view('owner.orders._board', ['orders' => $this->query($tab)->get(), 'tab' => $tab]);
    }

    /**
     * Polled every few seconds from every owner page. Cheap: two small queries.
     * "alerts" = orders the kitchen has not acknowledged yet (the panel rings while any exist).
     */
    public function poll()
    {
        $restaurant = $this->restaurant();
        $alerts = Order::forRestaurant($restaurant)->needsAttention()->with(['restaurantTable', 'items'])->orderBy('id')->limit(10)->get();
        $open = Order::forRestaurant($restaurant)->open();

        return response()->json([
            'alerts' => $alerts->map(fn (Order $o) => [
                'id' => $o->id,
                'key' => $o->id.'-'.$o->rounds,
                'number' => $o->number(),
                'table' => $o->tableLabel(),
                'added' => $o->seen_rounds > 0,
                'items' => $o->items->where('round', '>', $o->seen_rounds)->sum('quantity'),
                'customer' => trim($o->guestsLabel().($o->customer_name ? ' · '.$o->customer_name : '')),
            ])->values(),
            'active' => (clone $open)->count(),
            'sig' => md5((clone $open)->count().'|'.Order::forRestaurant($restaurant)->max('updated_at')),
        ])->header('Cache-Control', 'no-store');
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['accepts_qr_orders' => ['required', 'boolean']]);
        $this->restaurant()->profile()->updateOrCreate([], ['accepts_qr_orders' => (bool) $data['accepts_qr_orders']]);

        return $this->respond($data['accepts_qr_orders'] ? 'Table ordering is ON. Customers can order by scanning the table QR.' : 'Table ordering is OFF.', ['state' => (bool) $data['accepts_qr_orders']]);
    }

    public function action(Request $request, Order $order)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['accept', 'serve', 'cancel'])],
            'reason' => ['required_if:action,cancel', 'nullable', 'string', 'max:255'],
        ]);

        try {
            $order = match ($data['action']) {
                'accept' => $this->orders->accept($order, $request->user()),
                'serve' => $this->orders->serve($order, $request->user()),
                'cancel' => $this->orders->cancel($order, strip_tags($data['reason']), $request->user()),
            };
        } catch (OrderException $e) {
            return $this->fail($e);
        }

        $messages = ['accept' => 'Order '.$order->number().' accepted.', 'serve' => 'Order '.$order->number().' marked as served.', 'cancel' => 'Order '.$order->number().' cancelled.'];

        return $this->respond($messages[$data['action']]);
    }

    public function complete(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'khata_name' => ['nullable', 'string', 'max:120'],
            'khata_mobile' => ['required_if:payment_method,khata', 'nullable', 'string', 'max:15'],
        ]);

        try {
            $order = $this->orders->complete($order, $data['payment_method'], $request->user(),
                isset($data['khata_name']) ? strip_tags($data['khata_name']) : null, $data['khata_mobile'] ?? null);
        } catch (OrderException $e) {
            return $this->fail($e);
        }

        $msg = $order->payment_method === 'khata'
            ? 'Order '.$order->number().' completed. '.money($order->total).' added to Khata.'
            : 'Order '.$order->number().' completed. '.money($order->total).' received ('.Order::PAYMENT_METHODS[$order->payment_method].').';

        return $this->respond($msg, ['bill_url' => route('owner.orders.bill', $order)]);
    }

    public function removeItem(Order $order, OrderItem $item)
    {
        try {
            $order = $this->orders->removeItem($order, $item);
        } catch (OrderException $e) {
            return $this->fail($e);
        }

        return $this->respond($item->name.' removed. New total '.money($order->total).'.');
    }

    public function bill(Order $order)
    {
        return view('owner.orders.bill', ['order' => $order->load('items', 'restaurantTable', 'khataAccount.customer'), 'restaurant' => $this->restaurant()]);
    }

    // ------------------------------------------------------------------ helpers

    private function tab(Request $request): string
    {
        return array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'active';
    }

    private function query(string $tab)
    {
        $restaurant = $this->restaurant();
        $q = Order::forRestaurant($restaurant)->with(['restaurantTable', 'items']);

        return match ($tab) {
            'completed' => $q->where('status', 'completed')->whereDate('order_date', $restaurant->today())->latest('completed_at')->latest('id'),
            'cancelled' => $q->where('status', 'cancelled')->whereDate('order_date', $restaurant->today())->latest('cancelled_at')->latest('id'),
            // Unacknowledged first, then oldest first (kitchen queue order).
            default => $q->open()->orderByRaw('CASE WHEN rounds > seen_rounds THEN 0 ELSE 1 END')
                ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'preparing' THEN 1 ELSE 2 END")->orderBy('id'),
        };
    }

    private function fail(OrderException $e)
    {
        if (request()->expectsJson()) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return back()->with('error', $e->getMessage());
    }
}
