<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Extend student_fees.status ENUM to include 'overdue' and 'void'.
 *
 * 'overdue'  — pending fee whose due_date has passed (set by fees:update-overdue daily command)
 * 'void'     — fee reversed via credit note (soft accounting delete)
 *
 * MySQL requires a full MODIFY COLUMN to change an ENUM — there is no ALTER ENUM ADD syntax.
 * We drop the old default first, modify, then restore the default.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE student_fees
            MODIFY COLUMN status ENUM('pending','partial','paid','overdue','void')
            NOT NULL DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        // Revert any overdue/void rows to pending before shrinking the enum
        DB::statement("UPDATE student_fees SET status = 'pending' WHERE status IN ('overdue','void')");

        DB::statement("
            ALTER TABLE student_fees
            MODIFY COLUMN status ENUM('pending','partial','paid')
            NOT NULL DEFAULT 'pending'
        ");
    }
};
