<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\TableUnavailableException;
use App\Models\RestaurantTable;
use App\Models\TableReservation;
use App\Services\AuditLogger;
use App\Services\QrCodeService;
use App\Services\TableReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TableController extends OwnerController
{
    public function __construct(private TableReservationService $service, private QrCodeService $qr)
    {
    }

    public function index()
    {
        return view('owner.tables.index', ['tables' => $this->tablesQuery()->get()]);
    }

    /** JSON for live status polling on the dashboard / tables page. */
    public function status()
    {
        return response()->json([
            'tables' => $this->tablesQuery()->get()->map(fn (RestaurantTable $t) => $this->tablePayload($t)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $table = $this->restaurant()->tables()->create($data);
        AuditLogger::log('table.created', $table);

        return back()->with('success', $table->label().' added with a new QR code.');
    }

    public function update(Request $request, RestaurantTable $table)
    {
        $data = $this->validated($request, $table->id);
        if ($data['seating'] !== $table->seating && $table->openOrders()->exists()) {
            return back()->with('error', 'Finish or cancel the open orders on '.$table->label().' before changing Family / Public.');
        }
        $table->update($data);
        if ($data['seating'] === 'shared' && $table->status === RestaurantTable::STATUS_RESERVED) {
            // Public tables are never reserved as a whole.
            $this->service->ownerAction($table, 'available', $request->user());
        }

        return back()->with('success', $table->label().' updated.');
    }

    public function destroy(RestaurantTable $table)
    {
        if ($table->status !== 'available') {
            return back()->with('error', 'Release the table before deleting it.');
        }
        // Free the table number for reuse (unique index) while keeping reservation history.
        // '#' can never be typed by the owner (validation regex), so this cannot collide.
        $table->update(['name' => trim('Table '.$table->table_number.' '.($table->name ?? '')), 'table_number' => '#'.$table->id]);
        $table->delete();
        AuditLogger::log('table.deleted', $table);

        return back()->with('success', 'Table deleted.');
    }

    public function action(Request $request, RestaurantTable $table)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['reserve', 'occupy', 'release', 'available'])],
            'customer_name' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $table = $this->service->ownerAction($table, $data['action'], $request->user(), $data['customer_name'] ?? null);
        } catch (TableUnavailableException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 409)
                : back()->with('error', $e->getMessage());
        }

        $labels = ['reserve' => 'marked Reserved', 'occupy' => 'marked Occupied', 'release' => 'released', 'available' => 'marked Available'];

        return $this->respond($table->label().' '.$labels[$data['action']].'.', ['table' => $this->tablePayload($table)]);
    }

    public function qr(RestaurantTable $table)
    {
        return view('owner.tables.qr', [
            'table' => $table,
            'qr' => $this->qr->dataUri($table->qrUrl(), 500),
        ]);
    }

    public function qrPng(Request $request, RestaurantTable $table)
    {
        $png = $this->qr->png($table->qrUrl(), 1000);
        $name = Str::slug($this->restaurant()->name.'-table-'.$table->table_number).'-qr.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function print(RestaurantTable $table)
    {
        return view('owner.tables.print', [
            'restaurant' => $this->restaurant()->load('profile'),
            'cards' => [['table' => $table, 'qr' => $this->qr->dataUri($table->qrUrl(), 500)]],
        ]);
    }

    public function printAll()
    {
        return view('owner.tables.print', [
            'restaurant' => $this->restaurant()->load('profile'),
            'cards' => $this->tablesQuery()->get()->map(fn ($t) => ['table' => $t, 'qr' => $this->qr->dataUri($t->qrUrl(), 500)]),
        ]);
    }

    public function regenerate(RestaurantTable $table)
    {
        $this->service->regenerateQr($table);

        return back()->with('success', 'New QR generated for '.$table->label().'. Old printed QR codes no longer work.');
    }

    public function reservations(Request $request)
    {
        return view('owner.tables.reservations', [
            'reservations' => TableReservation::forRestaurant($this->restaurant())->with('table')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->date, fn ($q, $d) => $q->whereDate('reserved_at', $d))
                ->latest('reserved_at')->paginate(25)->withQueryString(),
        ]);
    }

    private function tablesQuery()
    {
        return RestaurantTable::forRestaurant($this->restaurant())->with(['activeReservation', 'openOrders'])
            ->orderByRaw('CAST(table_number AS UNSIGNED)')->orderBy('table_number');
    }

    private function tablePayload(RestaurantTable $t): array
    {
        $r = $t->activeReservation;

        return [
            'id' => $t->id,
            'label' => $t->label(),
            'status' => $t->status,
            'shared' => $t->isShared(),
            'seats_taken' => $t->seatsTaken(),
            'capacity' => $t->capacity,
            'customer_name' => $r?->customer_name,
            'since' => $r?->reserved_at?->diffForHumans(),
            'source' => $r?->source,
        ];
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('restaurant_tables')->where('restaurant_id', $this->restaurant()->id)->whereNull('deleted_at')->ignore($ignore)],
            'name' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'table_type' => ['required', Rule::in(RestaurantTable::TYPES)],
            'seating' => ['required', Rule::in(array_keys(RestaurantTable::SEATING))],
        ], ['table_number.unique' => 'A table with this number already exists.']);
    }
}
