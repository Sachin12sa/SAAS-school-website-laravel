<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Popup banners for the public landing site (central table).
 * Managed in Super Admin → Landing Page → Popup Banner; at most one
 * popup is active at a time and shows as an overlay on the home page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_popups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);                          // internal label, never shown publicly
            $table->string('heading')->nullable();                // card mode: big title
            $table->text('body')->nullable();                     // card mode: message
            $table->string('image_path')->nullable();             // image mode: uploaded banner
            $table->string('cta_label', 80)->nullable();
            $table->string('cta_url')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->dateTime('starts_at')->nullable();            // optional schedule window
            $table->dateTime('ends_at')->nullable();
            $table->unsignedSmallInteger('frequency_hours')->default(24); // 0 = every visit
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_popups');
    }
};
