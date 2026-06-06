<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds updated_by to attendance tables so we have a trace of who last
 * changed a record (e.g. flipped Absent → Present), complementing created_by.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['student_attendances', 'teacher_attendances'] as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'updated_by')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['student_attendances', 'teacher_attendances'] as $tbl) {
            if (Schema::hasColumn($tbl, 'updated_by')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->dropColumn('updated_by');
                });
            }
        }
    }
};
