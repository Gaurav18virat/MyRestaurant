<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One platform-wide customer identity per mobile number.
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('mobile', 15)->unique();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_otps', function (Blueprint $table) {
            $table->id();
            $table->string('mobile', 15)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'restaurant_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 100);
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150);
            $table->text('body');
            $table->string('photo_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('fingerprint', 64)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['restaurant_id', 'status', 'created_at']);
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('table_number', 20);
            $table->string('name', 80)->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->enum('table_type', ['standard', 'family', 'booth', 'outdoor', 'vip', 'bar'])->default('standard');
            $table->string('qr_token', 64)->unique();
            $table->timestamp('qr_generated_at')->nullable();
            $table->enum('status', ['available', 'reserved', 'occupied'])->default('available')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['restaurant_id', 'table_number']);
        });

        Schema::create('table_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('restaurant_table_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 100)->nullable();
            $table->enum('source', ['qr', 'manual'])->default('qr');
            $table->enum('status', ['reserved', 'occupied', 'released'])->default('reserved')->index();
            $table->timestamp('reserved_at');
            $table->timestamp('occupied_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'reserved_at']);
        });

        // A customer's credit account with one restaurant.
        Schema::create('khata_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->enum('customer_type', ['regular', 'monthly'])->default('regular')->index();
            // Denormalised running totals, always recalculated from the ledger inside a transaction.
            $table->decimal('total_purchases', 12, 2)->default(0);
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'customer_id']);
            $table->index(['restaurant_id', 'balance']);
        });

        // Purchases on credit. Never deleted; edits are audited.
        Schema::create('khata_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('khata_account_id')->constrained()->cascadeOnDelete();
            $table->date('transaction_date')->index();
            $table->string('description', 255);
            $table->decimal('amount', 12, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['khata_account_id', 'transaction_date']);
        });

        // Every payment is its own immutable row.
        Schema::create('khata_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('khata_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('khata_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'digital']);
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['khata_account_id', 'payment_date']);
        });

        // Single source of truth for financial reports.
        Schema::create('earnings_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->enum('entry_type', ['direct_sale', 'khata_sale', 'khata_payment']);
            $table->enum('payment_method', ['cash', 'digital', 'credit']);
            $table->boolean('is_received')->default(true);
            $table->decimal('amount', 12, 2);
            $table->date('record_date');
            $table->string('description', 255)->nullable();
            $table->foreignId('khata_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('khata_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['restaurant_id', 'record_date', 'entry_type']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('restaurant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80)->index();
            $table->nullableMorphs('auditable');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('login_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('event', 40); // login, logout, failed, finance_unlock
            $table->string('guard', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['login_activities', 'audit_logs', 'earnings_records', 'khata_payments', 'khata_transactions',
            'khata_accounts', 'table_reservations', 'restaurant_tables', 'reviews', 'customer_favorites',
            'customer_otps', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
