<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('class_subjects') && Schema::hasColumn('class_subjects', 'tenant_id')) {
            DB::statement('
                UPDATE class_subjects
                INNER JOIN classes ON classes.id = class_subjects.class_id
                SET class_subjects.tenant_id = classes.tenant_id
                WHERE class_subjects.tenant_id IS NULL OR class_subjects.tenant_id = ""
            ');
        }

        if (Schema::hasTable('class_subject_timetables') && Schema::hasColumn('class_subject_timetables', 'tenant_id')) {
            DB::statement('
                UPDATE class_subject_timetables
                INNER JOIN classes ON classes.id = class_subject_timetables.class_id
                SET class_subject_timetables.tenant_id = classes.tenant_id
                WHERE class_subject_timetables.tenant_id IS NULL OR class_subject_timetables.tenant_id = ""
            ');
        }
    }

    public function down(): void
    {
        //
    }
};
