<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * guests — how many persons the customer said are eating (asked after scanning the QR).
 * seats  — on a public table a group takes that many seats under one order, e.g. "2,3".
 *          seat_number keeps the first seat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('guests')->default(1)->after('seat_number');
            $table->string('seats', 120)->nullable()->after('guests');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['guests', 'seats']));
    }
};
