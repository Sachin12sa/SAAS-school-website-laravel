<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_heroes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();              // multi-tenant scope

            $table->string('page_slug');                       // about, contact, admissions…
            $table->string('page_label');                      // human label in admin

            // Content
            $table->string('badge_text')->nullable();
            $table->string('heading')->nullable();
            $table->text('subheading')->nullable();
            $table->string('primary_button_text')->nullable();
            $table->string('primary_button_url')->nullable();
            $table->string('secondary_button_text')->nullable();
            $table->string('secondary_button_url')->nullable();

            // Background
            $table->string('bg_image_path')->nullable();
            $table->decimal('bg_image_opacity', 3, 2)->default(0.22); // 0.00-1.00
            $table->string('bg_overlay_style')->default('dark');       // dark|light|gold

            // Appearance
            $table->string('badge_style')->default('white');           // white|gold
            $table->string('min_height')->default('68vh');
            $table->string('text_align')->default('center');           // center|left
            $table->boolean('show_rings')->default(true);

            // Stats strip
            $table->json('stats')->nullable();

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'page_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_heroes');
    }
};
