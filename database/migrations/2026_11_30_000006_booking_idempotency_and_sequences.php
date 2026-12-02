<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One token per rendered form: submitting the same form twice can never create two bookings.
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('idempotency_token', 64)->nullable()->unique()->after('reference');
        });

        // Per-year counter behind references like AAE-2026-0001 (row-locked, so concurrent bookings never clash).
        Schema::create('booking_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_sequences');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('idempotency_token'));
    }
};
