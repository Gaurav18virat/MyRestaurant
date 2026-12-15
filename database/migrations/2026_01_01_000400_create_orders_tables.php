<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table-QR ordering.
 *  - An order belongs to one table and one customer device (session).
 *  - Customers can keep adding items to their open order; each confirmation is a new "round".
 *    rounds > seen_rounds means the kitchen has not acknowledged the latest items yet (the ring keeps going).
 *  - Prices are copied onto order_items at order time, so later menu price changes never alter old orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->boolean('accepts_qr_orders')->default(true)->after('is_open');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('restaurant_table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->date('order_date');
            $table->unsignedInteger('daily_number');
            $table->string('customer_name', 100)->nullable();
            $table->string('device_key', 64)->index();
            $table->string('status', 20)->default('new')->index(); // new, preparing, served, completed, cancelled
            $table->unsignedSmallInteger('rounds')->default(1);
            $table->unsignedSmallInteger('seen_rounds')->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->string('payment_method', 20)->nullable(); // cash, digital, khata
            $table->foreignId('khata_account_id')->nullable()->constrained('khata_accounts')->nullOnDelete();
            $table->foreignId('khata_transaction_id')->nullable()->constrained('khata_transactions')->nullOnDelete();
            $table->foreignId('earnings_record_id')->nullable()->constrained('earnings_records')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('last_items_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['restaurant_id', 'order_date', 'daily_number']);
            $table->index(['restaurant_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->foreignId('daily_menu_item_id')->nullable()->constrained('daily_menu_items')->nullOnDelete();
            $table->string('name', 150);
            $table->boolean('is_veg')->default(true);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->unsignedSmallInteger('round')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::table('restaurant_profiles', fn (Blueprint $table) => $table->dropColumn('accepts_qr_orders'));
    }
};
