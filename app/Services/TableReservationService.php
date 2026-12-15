<?php

namespace App\Services;

use App\Exceptions\TableUnavailableException;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\TableReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * All table state changes go through here. Each change runs in a DB transaction
 * and takes a row lock (SELECT ... FOR UPDATE) on the table, so two customers
 * scanning the same QR at the same moment can never both reserve it.
 */
class TableReservationService
{
    public function reserveViaQr(string $token, ?string $customerName, ?string $ip = null): TableReservation
    {
        return DB::transaction(function () use ($token, $customerName, $ip) {
            /** @var RestaurantTable|null $table */
            $table = RestaurantTable::where('qr_token', $token)->lockForUpdate()->first();

            if (! $table || ! $table->restaurant || ! $table->restaurant->isPubliclyVisible()) {
                throw new TableUnavailableException('This QR code is not valid.');
            }

            if ($table->isShared()) {
                throw new TableUnavailableException('This is a public table shared seat by seat. Just order from your seat, no reservation needed.');
            }

            if ($table->status !== RestaurantTable::STATUS_AVAILABLE) {
                throw new TableUnavailableException('This table is already reserved.');
            }

            $table->update(['status' => RestaurantTable::STATUS_RESERVED]);

            return TableReservation::create([
                'restaurant_id' => $table->restaurant_id,
                'restaurant_table_id' => $table->id,
                'customer_name' => $customerName !== null && trim($customerName) !== '' ? trim($customerName) : null,
                'source' => 'qr',
                'status' => 'reserved',
                'reserved_at' => now(),
                'ip_address' => $ip,
            ]);
        });
    }

    /**
     * Owner actions: reserve | occupy | release | available
     */
    public function ownerAction(RestaurantTable $table, string $action, User $owner, ?string $customerName = null): RestaurantTable
    {
        return DB::transaction(function () use ($table, $action, $owner, $customerName) {
            $table = RestaurantTable::whereKey($table->id)->lockForUpdate()->firstOrFail();
            $active = TableReservation::where('restaurant_table_id', $table->id)
                ->whereIn('status', ['reserved', 'occupied'])->latest('reserved_at')->lockForUpdate()->first();
            $old = $table->status;

            switch ($action) {
                case 'reserve':
                    if ($table->status !== RestaurantTable::STATUS_AVAILABLE) {
                        throw new TableUnavailableException('This table is already reserved.');
                    }
                    TableReservation::create([
                        'restaurant_id' => $table->restaurant_id,
                        'restaurant_table_id' => $table->id,
                        'customer_name' => $customerName ?: null,
                        'source' => 'manual',
                        'status' => 'reserved',
                        'reserved_at' => now(),
                    ]);
                    $table->status = RestaurantTable::STATUS_RESERVED;
                    break;

                case 'occupy':
                    if ($active) {
                        $active->update(['status' => 'occupied', 'occupied_at' => now()]);
                    } else {
                        TableReservation::create([
                            'restaurant_id' => $table->restaurant_id,
                            'restaurant_table_id' => $table->id,
                            'customer_name' => $customerName ?: null,
                            'source' => 'manual',
                            'status' => 'occupied',
                            'reserved_at' => now(),
                            'occupied_at' => now(),
                        ]);
                    }
                    $table->status = RestaurantTable::STATUS_OCCUPIED;
                    break;

                case 'release':
                case 'available':
                    if ($active) {
                        $active->update(['status' => 'released', 'released_at' => now(), 'released_by' => $owner->id]);
                    }
                    $table->status = RestaurantTable::STATUS_AVAILABLE;
                    break;

                default:
                    throw new InvalidArgumentException('Unknown table action.');
            }

            $table->save();
            AuditLogger::log('table.'.$action, $table, ['status' => $old], ['status' => $table->status]);

            return $table->fresh('activeReservation');
        });
    }

    /**
     * Keep a table's status in step with its open orders. Must run inside the transaction that holds
     * the table's row lock (OrderService does this when an order is placed, completed or cancelled).
     *
     *  family: any open order → whole table Occupied; last bill completed → whole table Available.
     *  shared: Occupied only while every seat has an open order; a completed bill frees one seat.
     */
    public function syncWithOrders(RestaurantTable $table, ?string $customerName = null): RestaurantTable
    {
        $open = Order::where('restaurant_table_id', $table->id)->whereIn('status', Order::OPEN)->count();
        $active = TableReservation::where('restaurant_table_id', $table->id)
            ->whereIn('status', ['reserved', 'occupied'])->latest('reserved_at')->first();
        $old = $table->status;

        if ($table->isShared()) {
            if ($table->seatsTaken() >= $table->capacity) {
                $table->status = RestaurantTable::STATUS_OCCUPIED;
            } elseif ($table->status === RestaurantTable::STATUS_OCCUPIED && ! $active) {
                // Was full because of seat orders (not a manual "occupied"): a seat is free again.
                $table->status = RestaurantTable::STATUS_AVAILABLE;
            }
        } elseif ($open > 0) {
            if ($active) {
                if ($active->status === 'reserved') {
                    $active->update(['status' => 'occupied', 'occupied_at' => now()]);
                }
            } else {
                TableReservation::create([
                    'restaurant_id' => $table->restaurant_id,
                    'restaurant_table_id' => $table->id,
                    'customer_name' => $customerName ?: null,
                    'source' => 'qr',
                    'status' => 'occupied',
                    'reserved_at' => now(),
                    'occupied_at' => now(),
                ]);
            }
            $table->status = RestaurantTable::STATUS_OCCUPIED;
        } else {
            // Family finished and paid: the whole table is free for the next group.
            $active?->update(['status' => 'released', 'released_at' => now()]);
            $table->status = RestaurantTable::STATUS_AVAILABLE;
        }

        if ($table->isDirty('status')) {
            $table->save();
            AuditLogger::log('table.auto_'.$table->status, $table, ['status' => $old], ['status' => $table->status, 'open_orders' => $open]);
        }

        return $table;
    }

    public function regenerateQr(RestaurantTable $table): RestaurantTable
    {
        $table->update(['qr_token' => RestaurantTable::newToken(), 'qr_generated_at' => now()]);
        AuditLogger::log('table.qr_regenerated', $table);

        return $table;
    }
}
