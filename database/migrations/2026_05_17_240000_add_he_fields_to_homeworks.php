<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homeworks', function (Blueprint $table) {
            if (! Schema::hasColumn('homeworks', 'he_program_id')) {
                $table->unsignedBigInteger('he_program_id')->nullable()->after('section_id');
            }
            if (! Schema::hasColumn('homeworks', 'he_batch_id')) {
                $table->unsignedBigInteger('he_batch_id')->nullable()->after('he_program_id');
            }
            if (! Schema::hasColumn('homeworks', 'he_level_id')) {
                $table->unsignedBigInteger('he_level_id')->nullable()->after('he_batch_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('homeworks', function (Blueprint $table) {
            foreach (['he_program_id', 'he_batch_id', 'he_level_id'] as $col) {
                if (Schema::hasColumn('homeworks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
