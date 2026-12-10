<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog layanan, lokasi, jadwal, inventori kapasitas, dan aturan harga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->decimal('base_price', 15, 2)->default(0);
            $table->unsignedInteger('default_capacity')->default(1);
            $table->unsignedInteger('default_duration_minutes')->default(60);
            $table->string('fulfillment_type', 20)->default('ticket'); // ticket|voucher
            $table->unsignedInteger('max_per_booking')->default(10);
            $table->json('rules')->nullable();
            $table->string('status', 20)->default('active'); // active|inactive|draft
            $table->timestamps();
        });

        Schema::create('service_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('capacity');
            $table->string('type', 20)->default('regular'); // regular|recurring|special
            $table->uuid('recurrence_group')->nullable()->index();
            $table->string('status', 20)->default('open'); // open|closed|cancelled|completed
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['service_id', 'starts_at']);
        });

        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_capacity');
            $table->unsignedInteger('held_capacity')->default(0);
            $table->unsignedInteger('reserved_capacity')->default(0);
            $table->unsignedInteger('used_capacity')->default(0);
            $table->unsignedInteger('blocked_capacity')->default(0);
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('booking_id')->nullable()->index();
            $table->string('type', 20); // hold|release_hold|confirm|release_reserved|use|block|unblock|adjust
            $table->integer('quantity');
            $table->json('snapshot')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('service_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->cascadeOnDelete();
            // category|date_range|seasonal|day_of_week|dynamic|discount|promotion|tax|service_fee
            $table->string('type', 20)->index();
            $table->string('adjustment', 10)->default('percent'); // percent|fixed|set
            $table->decimal('value', 15, 4);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('min_occupancy_percent')->nullable();
            $table->string('promo_code', 40)->nullable()->index();
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('service_images');
        Schema::dropIfExists('services');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('service_categories');
    }
};
