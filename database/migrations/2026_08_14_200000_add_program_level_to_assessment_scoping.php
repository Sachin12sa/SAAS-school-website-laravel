<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Let an exam cover a higher-education level, not only a school class.
 *
 * `assessment_scopes` already carried program_id / batch_id / he_section_id,
 * but nothing wrote them, no screen offered them, and the roster query read
 * class_id alone. A higher-ed student has no class_id at all, so an HE exam
 * produced `where class_id = null` — never true — and came out with no
 * students. In this database that is 101 enrolled students who could not sit
 * an exam.
 *
 * The missing piece was the LEVEL. A programme's subjects hang off
 * `subjects.program_level_id`, and a student reaches a level through
 * program_enrollments → level_enrollments. The level is therefore the higher-ed
 * equivalent of a class: it decides both who sits the exam and which papers
 * exist, which is exactly the job class_id does for school classes.
 *
 * A note on the unique key. MySQL treats NULLs as distinct in a unique index,
 * so (assessment, NULL class, level 5, subject 3) can be inserted twice and the
 * index will not object. The real guard against duplicates is
 * SubjectSyncService, which checks before inserting and is tested for it; the
 * index is a backstop that happens to be strict only on the school-class side.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_scopes', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_scopes', 'program_level_id')) {
                // Nullable: a school-class scope has no level, and an HE scope
                // has no class. Exactly one of the two is set.
                $table->unsignedBigInteger('program_level_id')->nullable()->after('program_id');
            }
        });

        Schema::table('assessment_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_subjects', 'program_level_id')) {
                $table->unsignedBigInteger('program_level_id')->nullable()->after('section_id');
            }
        });

        Schema::table('assessment_subjects', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM assessment_subjects'))
                ->pluck('Key_name')->unique();

            if ($indexes->contains('asu_unique_class_subject')) {
                $table->dropUnique('asu_unique_class_subject');
            }
            if (! $indexes->contains('asu_unique_scope_subject')) {
                $table->unique(
                    ['tenant_id', 'assessment_id', 'class_id', 'program_level_id', 'subject_id'],
                    'asu_unique_scope_subject'
                );
            }
            if (! $indexes->contains('asu_level_idx')) {
                $table->index(['tenant_id', 'assessment_id', 'program_level_id'], 'asu_level_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessment_subjects', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM assessment_subjects'))
                ->pluck('Key_name')->unique();

            if ($indexes->contains('asu_unique_scope_subject')) {
                $table->dropUnique('asu_unique_scope_subject');
            }
            if ($indexes->contains('asu_level_idx')) {
                $table->dropIndex('asu_level_idx');
            }
            if (! $indexes->contains('asu_unique_class_subject')) {
                $table->unique(['tenant_id', 'assessment_id', 'class_id', 'subject_id'], 'asu_unique_class_subject');
            }
            if (Schema::hasColumn('assessment_subjects', 'program_level_id')) {
                $table->dropColumn('program_level_id');
            }
        });

        Schema::table('assessment_scopes', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_scopes', 'program_level_id')) {
                $table->dropColumn('program_level_id');
            }
        });
    }
};
