<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('customer_confirmed_at')->nullable()->after('status');
            $table->string('customer_confirmed_ip', 45)->nullable()->after('customer_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['customer_confirmed_at', 'customer_confirmed_ip']);
        });
    }
};
