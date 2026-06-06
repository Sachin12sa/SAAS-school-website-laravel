<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        // The grading_system column was created as ENUM('neb','percentage','gpa')
        // by an earlier HE migration. Convert it to varchar(40) to support all
        // the new grading system values: neb_marks, neb_marks_grade, neb_gpa,
        // percentage, gpa, custom.

        // Change column type FIRST (while values are still short ENUM values)
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE exams MODIFY COLUMN grading_system VARCHAR(40) NOT NULL DEFAULT 'neb_marks_grade'");
        }

        // Then remap old ENUM values to new naming scheme
        DB::statement("
            UPDATE exams
            SET grading_system = CASE grading_system
                WHEN 'neb'        THEN 'neb_marks_grade'
                WHEN 'percentage' THEN 'percentage'
                WHEN 'gpa'        THEN 'gpa'
                ELSE 'neb_marks_grade'
            END
        ");
    }

    public function down(): void
    {
        if (! Schema::hasTable('exams')) {
            return;
        }

        // Revert to original ENUM (data loss of new values is accepted on rollback)
        DB::statement("
            UPDATE exams
            SET grading_system = CASE grading_system
                WHEN 'neb_marks_grade' THEN 'neb'
                WHEN 'neb_marks'       THEN 'neb'
                WHEN 'neb_gpa'         THEN 'neb'
                WHEN 'percentage'      THEN 'percentage'
                WHEN 'gpa'             THEN 'gpa'
                ELSE 'neb'
            END
        ");

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE exams MODIFY COLUMN grading_system ENUM('neb','percentage','gpa') NOT NULL DEFAULT 'neb'");
        }
    }
};
