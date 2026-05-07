<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normalise menu_items.template_key to 'all'.
 *
 * Template filtering has been removed: every menu item now shows on both
 * templates unless the admin explicitly hides it via is_visible = false.
 * This migration flips all existing rows to 'all' and updates the column
 * default so future inserts also land on 'all'.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Flip every existing row — no matter what value was stored before
        DB::table('menu_items')->update(['template_key' => 'all']);

        // Change the column default so raw inserts also get 'all'
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('template_key', 40)->default('all')->change();
        });
    }

    public function down(): void
    {
        // Restore previous default (template_1); rows stay as 'all' — reversible schema only
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('template_key', 40)->default('template_1')->change();
        });
    }
};
