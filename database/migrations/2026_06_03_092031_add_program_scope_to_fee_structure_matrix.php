<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the fee structure matrix to support Higher Education.
 *
 * School (K-10) uses: class_id + section_id
 * Higher Ed uses:    program_id + program_level_id (semester/year)
 *
 * Both share the same matrix table — class_id becomes nullable so an HE
 * row can use program_id/program_level_id instead of a class.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_structure_matrix', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_structure_matrix', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->after('section_id');
                $table->index('program_id');
            }
            if (!Schema::hasColumn('fee_structure_matrix', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
                $table->index('program_level_id');
            }
        });

        // class_id must become nullable so HE rows (no class) are valid
        Schema::table('fee_structure_matrix', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('fee_structure_matrix', function (Blueprint $table) {
            if (Schema::hasColumn('fee_structure_matrix', 'program_id')) {
                $table->dropIndex(['program_id']);
                $table->dropColumn('program_id');
            }
            if (Schema::hasColumn('fee_structure_matrix', 'program_level_id')) {
                $table->dropIndex(['program_level_id']);
                $table->dropColumn('program_level_id');
            }
        });
    }
};
