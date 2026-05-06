<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_blocks', function (Blueprint $table) {
            if (! Schema::hasColumn('page_blocks', 'subtitle')) {
                $table->string('subtitle', 500)->nullable()->after('title');
            }

            if (! Schema::hasColumn('page_blocks', 'button_text')) {
                $table->string('button_text', 100)->nullable()->after('image_path');
            }

            if (! Schema::hasColumn('page_blocks', 'button_url')) {
                $table->string('button_url', 500)->nullable()->after('button_text');
            }

            if (! Schema::hasColumn('page_blocks', 'extra')) {
                $table->json('extra')->nullable()->after('button_url');
            }

            if (! Schema::hasColumn('page_blocks', 'order')) {
                $table->integer('order')->default(0)->after('settings');
            }
        });

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE page_blocks MODIFY page_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE page_blocks MODIFY type VARCHAR(80) NOT NULL DEFAULT "text"');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE page_blocks ALTER COLUMN page_id DROP NOT NULL');
            DB::statement('ALTER TABLE page_blocks ALTER COLUMN type TYPE VARCHAR(80)');
            DB::statement("ALTER TABLE page_blocks ALTER COLUMN type SET DEFAULT 'text'");
        } elseif ($driver === 'sqlite') {
            // SQLite keeps the original column affinity. The model and seeders still
            // work because SQLite does not enforce Laravel's old enum definition.
        }

        DB::table('page_blocks')
            ->whereNull('order')
            ->update(['order' => DB::raw('COALESCE(sort_order, 0)')]);
    }

    public function down(): void
    {
        Schema::table('page_blocks', function (Blueprint $table) {
            foreach (['subtitle', 'button_text', 'button_url', 'extra', 'order'] as $column) {
                if (Schema::hasColumn('page_blocks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
