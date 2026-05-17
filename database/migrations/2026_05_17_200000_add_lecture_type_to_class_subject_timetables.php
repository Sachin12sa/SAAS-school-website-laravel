<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_subject_timetables', function (Blueprint $table) {
            if (! Schema::hasColumn('class_subject_timetables', 'lecture_type')) {
                // lecture = standard 1hr session, tutorial = small group, lab/practical = 2-3hr, seminar = visiting speaker
                $table->enum('lecture_type', ['lecture', 'tutorial', 'lab', 'practical', 'seminar'])
                    ->default('lecture')
                    ->nullable()
                    ->after('timetable_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('class_subject_timetables', function (Blueprint $table) {
            $table->dropColumn('lecture_type');
        });
    }
};
