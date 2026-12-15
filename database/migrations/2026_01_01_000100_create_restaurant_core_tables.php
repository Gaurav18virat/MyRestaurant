<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('icon', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_category_id')->nullable()->constrained('restaurant_categories')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('address', 255);
            $table->string('city', 100)->index();
            $table->string('timezone', 60)->default('Asia/Kolkata');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_active', 'created_at']);
            $table->unique('user_id'); // one restaurant per owner account
        });

        Schema::create('restaurant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('twitter_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            // Manual master switch: owner can force the restaurant "closed".
            $table->boolean('is_open')->default(true);
            $table->date('temporary_closed_until')->nullable();
            $table->string('closure_message', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('restaurant_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday ... 6 = Saturday
            $table->boolean('is_closed')->default(false); // weekly holiday
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->time('lunch_start')->nullable();
            $table->time('lunch_end')->nullable();
            $table->time('dinner_start')->nullable();
            $table->time('dinner_end')->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'day_of_week']);
        });

        Schema::create('restaurant_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('reason', 150)->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'holiday_date']);
        });

        Schema::create('theme_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->json('settings');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('restaurant_themes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('theme_preset_id')->nullable()->constrained('theme_presets')->nullOnDelete();
            $table->string('primary_color', 7)->default('#ff5a1f');
            $table->string('secondary_color', 7)->default('#1f2937');
            $table->string('background_color', 7)->default('#f7f7fb');
            $table->string('text_color', 7)->default('#1f2937');
            $table->string('button_color', 7)->default('#ff5a1f');
            $table->string('font_family', 60)->default('Plus Jakarta Sans');
            $table->enum('card_style', ['rounded', 'sharp', 'elevated', 'outline'])->default('rounded');
            $table->enum('header_style', ['cover', 'compact', 'centered'])->default('cover');
            $table->enum('mode', ['light', 'dark'])->default('light');
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('restaurant_themes');
        Schema::dropIfExists('theme_presets');
        Schema::dropIfExists('restaurant_holidays');
        Schema::dropIfExists('restaurant_hours');
        Schema::dropIfExists('restaurant_profiles');
        Schema::dropIfExists('restaurants');
        Schema::dropIfExists('restaurant_categories');
    }
};
