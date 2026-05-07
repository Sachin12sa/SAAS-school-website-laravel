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
            if (! Schema::hasColumn('page_blocks', 'template_key')) {
                $table->string('template_key', 40)->nullable()->after('tenant_id')->index();
            }
        });

        DB::table('page_blocks')
            ->whereNull('page_id')
            ->whereNull('template_key')
            ->update(['template_key' => 'template_1']);
    }

    public function down(): void
    {
        Schema::table('page_blocks', function (Blueprint $table) {
            if (Schema::hasColumn('page_blocks', 'template_key')) {
                $table->dropColumn('template_key');
            }
        });
    }
};
