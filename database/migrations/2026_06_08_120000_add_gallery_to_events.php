<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link a website event to a gallery album (shown on the event page).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'gallery_id')) {
                $table->unsignedBigInteger('gallery_id')->nullable()->after('featured_image')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'gallery_id')) {
                $table->dropColumn('gallery_id');
            }
        });
    }
};
