<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique(); // e.g. AAE-2026-0001
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email');
            $table->date('event_date')->index();
            $table->string('event_type', 40);
            $table->string('event_type_other')->nullable();
            $table->string('area', 60);          // Lahore area, e.g. DHA
            $table->string('venue');             // venue / address
            $table->unsignedInteger('guests');
            $table->unsignedInteger('total_cups');
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedInteger('estimated_total')->default(0); // PKR, approximate
            $table->string('status', 20)->default('pending')->index();
            $table->text('notes')->nullable();          // customer's notes
            $table->text('internal_notes')->nullable(); // admin only
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');          // snapshot, in case the menu changes later
            $table->unsignedInteger('unit_price'); // snapshot
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
    }
};
