<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            if (! Schema::hasColumn('menu_items', 'is_visible')) {
                $table->boolean('is_visible')->default(true)->after('sort_order');
            }

            if (! Schema::hasColumn('menu_items', 'template_key')) {
                $table->string('template_key', 40)->default('template_1')->after('is_visible');
            }
        });

        DB::table('menu_items')->whereNull('template_key')->update(['template_key' => 'template_1']);
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            foreach (['is_visible', 'template_key'] as $column) {
                if (Schema::hasColumn('menu_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
