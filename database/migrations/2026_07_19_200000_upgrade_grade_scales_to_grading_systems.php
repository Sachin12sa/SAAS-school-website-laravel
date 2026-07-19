<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grading System Builder upgrade — a grade scale becomes a full "grading
 * system": versioned description + a calculation methodology that controls
 * how the GPA is aggregated from subject grade points.
 *
 * methodology:
 *   simple          → GPA = Σ subject GP ÷ number of subjects
 *   credit_weighted → GPA = Σ (GP × (theory+practical credit)) ÷ Σ credits  (NEB)
 *   cgpa            → GPA = Σ (GP × total credit hour) ÷ Σ total credit hours
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grade_scales', function (Blueprint $table) {
            if (! Schema::hasColumn('grade_scales', 'description')) {
                $table->string('description')->nullable()->after('name');
            }
            if (! Schema::hasColumn('grade_scales', 'methodology')) {
                $table->string('methodology', 30)->default('credit_weighted')->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('grade_scales', function (Blueprint $table) {
            foreach (['methodology', 'description'] as $col) {
                if (Schema::hasColumn('grade_scales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
