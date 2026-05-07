<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_heroes', function (Blueprint $table) {
            if (! Schema::hasColumn('page_heroes', 'template_style')) {
                $table->string('template_style', 30)->default('aurora')->after('badge_style');
            }

            if (! Schema::hasColumn('page_heroes', 'animation_style')) {
                $table->string('animation_style', 30)->default('reveal')->after('template_style');
            }
        });
    }

    public function down(): void
    {
        Schema::table('page_heroes', function (Blueprint $table) {
            if (Schema::hasColumn('page_heroes', 'animation_style')) {
                $table->dropColumn('animation_style');
            }

            if (Schema::hasColumn('page_heroes', 'template_style')) {
                $table->dropColumn('template_style');
            }
        });
    }
};
