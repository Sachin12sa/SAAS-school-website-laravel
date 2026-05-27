<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addon_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('features');               // slugs this add-on unlocks
            $table->unsignedInteger('price');        // in NPR (minor unit: paisa would need decimal)
            $table->string('currency')->default('NPR');
            $table->enum('billing_interval', ['month', 'year'])->default('month');
            $table->string('badge')->nullable();     // e.g. "Popular", "New"
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_catalog');
    }
};
