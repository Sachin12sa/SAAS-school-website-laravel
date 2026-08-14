<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Re-activate the subjects the Nepali school seeder switched off.
 *
 * On both `subjects` and `class_subjects`, status 0 is ACTIVE and 1 is
 * Inactive — the opposite of the usual convention, and NepaliSchoolSeeder wrote
 * 1 in both places. Everything it created was therefore invisible to
 * `ClassSubjectModel::mySubject()`, which filters `status = 0` on both tables.
 *
 * The visible effect was a school whose classes appeared to study nothing:
 * no subjects on the timetable, and an exam that came out with no papers, no
 * students to mark, and an empty routine.
 *
 * Only rows never edited since creation are repaired. A school that
 * deliberately retired a subject did so through a form, which touches
 * `updated_at`; a seeded row still has both timestamps equal. Flipping every
 * inactive row would silently bring back subjects the school meant to retire.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['subjects', 'class_subjects'] as $table) {
            DB::table($table)
                ->where('status', 1)
                ->where('is_delete', 0)
                ->whereRaw('created_at = updated_at')
                ->update(['status' => 0]);
        }
    }

    public function down(): void
    {
        // Deliberately irreversible. Re-deactivating these would restore a bug,
        // and there is no record of which rows this migration touched — the
        // repair makes them indistinguishable from correctly-seeded rows.
    }
};
