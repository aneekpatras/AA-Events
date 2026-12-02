<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each landing / area page can carry its own questions and answers (also used for FAQPage structured data).
        Schema::table('pages', function (Blueprint $table) {
            $table->json('faqs')->nullable()->after('content');
        });

        // Only reviews marked as real are ever put into Google's structured data.
        Schema::table('testimonials', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', fn (Blueprint $table) => $table->dropColumn('is_verified'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('faqs'));
    }
};
