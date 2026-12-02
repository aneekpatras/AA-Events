<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Adds columns and a table only. Nothing is deleted or rewritten except the has_estimate flag of existing bookings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->time('event_start_time')->nullable()->after('event_date');
            $table->time('event_end_time')->nullable()->after('event_start_time');
            $table->boolean('has_estimate')->default(false)->after('estimated_total');
            $table->unsignedInteger('advance_amount')->nullable()->after('has_estimate');
            $table->unsignedTinyInteger('advance_percent')->nullable()->after('advance_amount');
            $table->boolean('advance_received')->default(false)->after('advance_percent');
            $table->date('advance_received_at')->nullable()->after('advance_received');
            $table->string('advance_note', 200)->nullable()->after('advance_received_at');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('estimated_total')->nullable()->default(null)->change(); // enquiries have no price yet
        });

        // Existing bookings that have drinks already had an estimate.
        DB::table('bookings')->whereExists(fn ($q) => $q->select(DB::raw(1))->from('booking_items')->whereColumn('booking_items.booking_id', 'bookings.id'))
            ->update(['has_estimate' => true]);

        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('bank'); // bank, jazzcash, easypaisa, other
            $table->string('bank_name', 80);
            $table->string('account_title', 120);
            $table->string('account_number', 60);
            $table->string('iban', 40)->nullable();
            $table->string('qr_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_accounts');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['event_start_time', 'event_end_time', 'has_estimate', 'advance_amount', 'advance_percent', 'advance_received', 'advance_received_at', 'advance_note']);
        });
    }
};
