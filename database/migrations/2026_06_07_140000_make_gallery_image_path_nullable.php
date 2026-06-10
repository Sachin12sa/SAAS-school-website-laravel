<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video gallery items have no image_path (they use video_url), so allow it to be null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_gallery_images', function (Blueprint $table) {
            $table->string('image_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Leave nullable — reverting could fail on existing video rows.
    }
};
