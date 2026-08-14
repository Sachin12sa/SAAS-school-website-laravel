<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A subject on an exam belongs to a CLASS, not to the exam as a whole.
 *
 * `assessment_subjects` was keyed (assessment, subject). One row meant one
 * subject for the entire exam, which cannot express what every school actually
 * does:
 *
 *   - Class 10 sits Accountancy; Class 11 sits Physics. Same exam, different
 *     subject lists. The old key forced one union list onto both.
 *   - Class 10 sits Maths on Sunday and Class 11 sits Maths on Monday. Same
 *     subject, two dates. Sessions hang off assessment_subject_id, so with one
 *     row per subject there was exactly one date for everybody.
 *   - Class 10 Maths is out of 100, Class 5 Maths is out of 50. The old shape
 *     had to pick one and call the difference a "conflict".
 *
 * The school already records the right answer in `class_subjects`. Keying by
 * class lets the exam read it instead of asking an exam officer to retype
 * eighty rows and then get the marks wrong.
 *
 * class_id is nullable rather than required: an assessment created before this
 * migration has rows that belong to no particular class, and inventing one for
 * them would be a guess. They are backfilled where the assessment has exactly
 * one class — which is unambiguous — and left null otherwise, where the screens
 * treat null as "every class on this exam", the old behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_subjects', 'class_id')) {
                $table->unsignedBigInteger('class_id')->nullable()->after('assessment_id');
            }
            if (! Schema::hasColumn('assessment_subjects', 'section_id')) {
                // Nullable and usually null: a school splits a class into
                // sections for teaching, but sections almost always sit the
                // same paper. Present for the rare school that does otherwise.
                $table->unsignedBigInteger('section_id')->nullable()->after('class_id');
            }
        });

        // Backfill before the new unique key goes on, or an exam that legitimately
        // covers two classes would collide with itself.
        $this->backfill();

        Schema::table('assessment_subjects', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM assessment_subjects'))
                ->pluck('Key_name')->unique();

            if ($indexes->contains('asu_unique_subject')) {
                $table->dropUnique('asu_unique_subject');
            }
            if (! $indexes->contains('asu_unique_class_subject')) {
                $table->unique(
                    ['tenant_id', 'assessment_id', 'class_id', 'subject_id'],
                    'asu_unique_class_subject'
                );
            }
            if (! $indexes->contains('asu_class_idx')) {
                // The query every screen now makes: this exam, this class.
                $table->index(['tenant_id', 'assessment_id', 'class_id'], 'asu_class_idx');
            }
        });
    }

    /**
     * Give existing rows a class where there is only one it could be.
     *
     * An assessment scoped to a single class had that class implied all along,
     * so writing it down loses nothing. An assessment covering several has no
     * single right answer, and a guess there would silently move a subject to
     * the wrong class — those stay null and keep behaving as before.
     */
    private function backfill(): void
    {
        $single = DB::table('assessment_scopes')
            ->select('assessment_id', DB::raw('MIN(class_id) as class_id'), DB::raw('COUNT(*) as scopes'))
            ->groupBy('assessment_id')
            ->having('scopes', '=', 1)
            ->get();

        foreach ($single as $row) {
            DB::table('assessment_subjects')
                ->where('assessment_id', $row->assessment_id)
                ->whereNull('class_id')
                ->update(['class_id' => $row->class_id]);
        }
    }

    public function down(): void
    {
        Schema::table('assessment_subjects', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM assessment_subjects'))
                ->pluck('Key_name')->unique();

            if ($indexes->contains('asu_unique_class_subject')) {
                $table->dropUnique('asu_unique_class_subject');
            }
            if ($indexes->contains('asu_class_idx')) {
                $table->dropIndex('asu_class_idx');
            }
            if (! $indexes->contains('asu_unique_subject')) {
                $table->unique(['tenant_id', 'assessment_id', 'subject_id'], 'asu_unique_subject');
            }

            foreach (['section_id', 'class_id'] as $column) {
                if (Schema::hasColumn('assessment_subjects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
