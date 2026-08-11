<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Combined assessments (V2 spec §12, replacement map row 13).
 *
 * V1's exam_weightages held exam → component_exam → weight, which supports
 * exactly one combination method: weighted. The V2 model generalises it:
 *
 *   - a source can be marked as the BASE exam (the previous year/term result a
 *     combined result builds on), which the spec calls out specifically
 *   - the method lives on the parent assessment, so the same source rows serve
 *     weighted, aggregate, average, best-of and current+previous
 *   - weight is nullable, because only the weighted method uses it
 *
 * V1's exam_weightages table is untouched and keeps serving V1 exams.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_sources', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // The combined assessment, and one assessment feeding it.
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('source_assessment_id');

            // Only the weighted method reads this; null elsewhere.
            $table->decimal('weight', 6, 2)->nullable();

            // The base exam is a source with standing: it is what the combined
            // result builds ON, and it is shown first in the UI.
            $table->boolean('is_base')->default(false);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'assessment_id', 'source_assessment_id'], 'asrc_unique_source');
            $table->index(['tenant_id', 'assessment_id'], 'asrc_tenant_assessment_idx');
        });

        Schema::table('assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('assessments', 'combination_method')) {
                // weighted | aggregate | average | best_of | current_previous
                $table->string('combination_method', 30)->nullable()->after('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            if (Schema::hasColumn('assessments', 'combination_method')) {
                $table->dropColumn('combination_method');
            }
        });

        Schema::dropIfExists('assessment_sources');
    }
};
