<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Explicit entry locking (audit gap G6) — V1's `marks_registers.is_locked`.
 *
 * V2 locked entry only as a side effect of the result lifecycle: nothing was
 * closed until someone pressed Verify, which happens AFTER Calculate. That
 * leaves a real window — all marks are in, the coordinator is checking the
 * results, and a teacher can still change a mark underneath them. V1 closed
 * that window with an explicit lock on the register.
 *
 * DEVIATION FROM THE SPEC, recorded as §58 of the Advanced Specification asks:
 *
 *   Spec:     ENTRY_OPEN and LOCKED as lifecycle STATES
 *             (Master §7, Advanced §8)
 *   Built:    an entry lock alongside `status`, not inside it
 *   Reason:   entry-lock is orthogonal to the result lifecycle. A school can
 *             legitimately want entry closed while an assessment is still
 *             Draft (marks collected, nothing calculated), and it can want
 *             entry briefly reopened after Calculate to fix one mark before
 *             verification. Folding both into one enum forces a single
 *             ordering on two independent facts, and every transition, policy
 *             and test in the engine already depends on that enum.
 *   Impact:   `isLockedForEntry()` becomes "locked by status OR by the lock",
 *             so every existing caller keeps working unchanged.
 *   Migration: additive, nullable; an unlocked assessment behaves exactly as
 *             it does today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('assessments', 'entry_locked_at')) {
                // dateTime, not timestamp — the project rule for nullable times.
                $table->dateTime('entry_locked_at')->nullable()->after('published_by');
            }
            if (! Schema::hasColumn('assessments', 'entry_locked_by')) {
                $table->unsignedBigInteger('entry_locked_by')->nullable()->after('entry_locked_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            foreach (['entry_locked_by', 'entry_locked_at'] as $column) {
                if (Schema::hasColumn('assessments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
