<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('exam_schedules', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('section_id')->index();
            }
            if (! Schema::hasColumn('exam_schedules', 'batch_id')) {
                $table->unsignedBigInteger('batch_id')->nullable()->after('program_level_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('exam_schedules', function (Blueprint $table) {
            $table->dropColumn(['program_level_id', 'batch_id']);
        });
    }
};
