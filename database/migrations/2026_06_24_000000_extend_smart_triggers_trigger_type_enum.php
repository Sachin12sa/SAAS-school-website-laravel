<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Schema-drift fix: SmartTrigger::TYPES grew (Audit C8) to include
 * exam_below_threshold, birthday and library_overdue, but the trigger_type
 * ENUM was never widened — so creating any of those types failed with a DB
 * constraint error (500). Widen the ENUM to match the model.
 *
 * Raw ALTER because Doctrine DBAL doesn't handle ENUM changes; valid on both
 * MariaDB 10.4 (dev) and MySQL 8 (prod).
 */
return new class extends Migration
{
    private const ALL = "'absence_streak','fee_overdue','attendance_low','exam_below_threshold','birthday','library_overdue'";
    private const ORIGINAL = "'absence_streak','fee_overdue','attendance_low'";

    public function up(): void
    {
        DB::statement("ALTER TABLE smart_triggers MODIFY COLUMN trigger_type ENUM(" . self::ALL . ") NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE smart_triggers MODIFY COLUMN trigger_type ENUM(" . self::ORIGINAL . ") NOT NULL");
    }
};
