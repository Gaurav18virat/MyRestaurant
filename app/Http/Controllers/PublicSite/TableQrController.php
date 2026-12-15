<?php

namespace App\Http\Controllers\PublicSite;

use App\Exceptions\TableUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\KhataService;
use App\Services\OrderService;
use App\Services\TableReservationService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TableQrController extends Controller
{
    public function show(Request $request, string $token, OrderService $orders)
    {
        $table = $this->findTable($token);
        $mine = $this->myReservationId($request, $table);
        $device = $request->session()->get('order_device_key');
        $ids = (array) $request->session()->get('my_orders', []);
        $openOrder = Order::where('restaurant_table_id', $table->id)->open()
            ->where(fn ($q) => $q->when($device, fn ($w) => $w->where('device_key', $device))->orWhereIn('id', $ids ?: [0]))
            ->latest('id')->first();

        return view('public.table-qr', [
            'table' => $table,
            'restaurant' => $table->restaurant,
            'mine' => $mine,
            'ordering' => $orders->availability($table->restaurant),
            'openOrder' => $openOrder,
            'seatsFree' => $table->isShared() ? $table->seatsFree() : null,
        ]);
    }

    public function reserve(Request $request, string $token, TableReservationService $service)
    {
        $data = $request->validate(['customer_name' => ['nullable', 'string', 'max:100']]);

        try {
            $reservation = $service->reserveViaQr($token, isset($data['customer_name']) ? strip_tags($data['customer_name']) : null, $request->ip());
        } catch (TableUnavailableException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        // Remember on this device which reservation is "mine" so a refresh shows success, not "already reserved".
        $request->session()->put('my_reservations.'.$reservation->restaurant_table_id, $reservation->id);
        $table = $reservation->table;

        return response()->json([
            'ok' => true,
            'message' => 'Table reserved successfully!',
            'table' => 'Table '.$table->table_number,
            'customer_name' => $reservation->customer_name,
            'reserved_at' => $reservation->reserved_at->format('d M Y, g:i A'),
        ]);
    }

    /** Join the restaurant's Khata Book from the table QR page. */
    public function khata(Request $request, string $token, KhataService $khata)
    {
        $table = $this->findTable($token);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'max:15'],
        ]);

        try {
            $khata->openAccount($table->restaurant, strip_tags($data['name']), $data['mobile']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'errors' => ['mobile' => [$e->getMessage()]]], 422);
        }

        // Deliberately identical response for new and existing customers: no account enumeration,
        // and no account data is ever returned here. Customers view their khata after OTP login.
        return response()->json([
            'ok' => true,
            'message' => 'You are registered in '.$table->restaurant->name.'\'s Khata Book. Your purchases can now be added to your account.',
            'login_url' => route('customer.login'),
        ]);
    }

    private function findTable(string $token): RestaurantTable
    {
        $table = RestaurantTable::where('qr_token', $token)->with('restaurant.profile')->first();
        abort_unless($table && $table->restaurant && $table->restaurant->isPubliclyVisible(), 404);

        return $table;
    }

    private function myReservationId(Request $request, RestaurantTable $table): ?int
    {
        $id = $request->session()->get('my_reservations.'.$table->id);
        if (! $id) {
            return null;
        }

        return $table->activeReservation()->where('id', $id)->exists() ? (int) $id : null;
    }
}
