<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Messages sent from the Contact page form.
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 20)->nullable();
            $table->text('message');
            $table->string('ip_address', 45)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // Image size, so the gallery can reserve space (no layout jump while images lazy-load).
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->unsignedSmallInteger('width')->nullable()->after('thumb_path');
            $table->unsignedSmallInteger('height')->nullable()->after('width');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', fn (Blueprint $table) => $table->dropColumn(['width', 'height']));
        Schema::dropIfExists('contact_messages');
    }
};
