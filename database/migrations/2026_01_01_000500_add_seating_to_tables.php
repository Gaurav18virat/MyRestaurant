<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seating modes:
 *  family — the whole table belongs to one group. Every phone at the table adds to the same order;
 *           the table is freed when that bill is completed.
 *  shared — public table, booked seat by seat. Each phone gets its own seat + order + bill;
 *           a seat is freed as soon as that person's bill is completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('seating', 10)->default('family')->after('table_type');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('seat_number')->nullable()->after('restaurant_table_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('seat_number'));
        Schema::table('restaurant_tables', fn (Blueprint $table) => $table->dropColumn('seating'));
    }
};
