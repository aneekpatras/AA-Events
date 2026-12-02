<?php

use App\Support\AboutDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extra editable blocks for a page (About: pictures, "why choose us" cards, "how it works" steps).
        Schema::table('pages', function (Blueprint $table) {
            $table->json('extras')->nullable()->after('faqs');
        });

        // Existing About page: add the current text as defaults. Never touches the owner's own text.
        AboutDefaults::backfill();
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('extras'));
    }
};