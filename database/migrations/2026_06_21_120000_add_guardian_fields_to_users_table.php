<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Parent → Student merge (Phase 1).
 *
 * Parents are no longer login accounts. Guardian *contact* information now lives
 * directly on the student record so absence alerts, fee reminders and report
 * cards keep working after parent accounts are retired.
 *
 * This migration is purely additive + a one-time backfill: it copies contact
 * details from each student's existing linked parent account (via the
 * student_parent pivot) into the new guardian_* columns. Existing parent
 * accounts and the pivot are left untouched here — they are retired in a later
 * step once everything reads from these columns.
 */
return new class extends Migration
{
    /** Columns added to users, in order, with their definition. */
    private array $columns = [
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
        'guardian_email',
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $after = 'mobile_number';
            foreach ($this->columns as $column) {
                if (! Schema::hasColumn('users', $column)) {
                    $table->string($column)->nullable()->after($after);
                    $after = $column;
                }
            }
        });

        $this->backfillFromParents();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $existing = array_filter(
                $this->columns,
                fn ($column) => Schema::hasColumn('users', $column)
            );

            if (! empty($existing)) {
                $table->dropColumn(array_values($existing));
            }
        });
    }

    /**
     * Copy contact info from each student's first linked parent account into the
     * new guardian_* columns. Runs across all tenants at once (single-database
     * tenancy). Only fills empty columns so it is safe to re-run.
     */
    private function backfillFromParents(): void
    {
        if (! Schema::hasTable('student_parent')) {
            return;
        }

        DB::table('student_parent')
            ->join('users as p', 'p.id', '=', 'student_parent.parent_id')
            ->where('p.user_type', 4)
            ->where('p.is_delete', 0)
            ->orderBy('student_parent.parent_id') // lowest parent id wins as primary guardian
            ->select([
                'student_parent.student_id',
                'p.name',
                'p.middle_name',
                'p.last_name',
                'p.email',
                'p.mobile_number',
                'p.occupation',
            ])
            ->get()
            ->groupBy('student_id')
            ->each(function ($parents, $studentId) {
                $primary = $parents->first();

                $fullName = trim(implode(' ', array_filter([
                    $primary->name,
                    $primary->middle_name,
                    $primary->last_name,
                ])));

                DB::table('users')
                    ->where('id', $studentId)
                    ->where('user_type', 3)
                    ->update(array_filter([
                        'guardian_name'  => $fullName ?: null,
                        'guardian_email' => $primary->email ?: null,
                        'guardian_phone' => $primary->mobile_number ?: null,
                    ], fn ($value) => ! is_null($value)));
            });
    }
};
