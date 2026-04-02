<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('tenant_id');
            $table->enum('type', [
                'hero', 'feature', 'text', 'gallery',
                'cta', 'stats', 'testimonials', 'map'
            ])->default('text');
            $table->string('title')->nullable();
            $table->longText('content')->nullable();
            $table->string('image_path')->nullable();
            $table->json('settings')->nullable(); // extra config: button text, colors, etc.
            $table->integer('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'page_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('page_blocks'); }
};
