<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reception module audit improvements:
 * 1. reception_call_logs   — add follow_up_done_at (track completion)
 * 2. hostel_gate_passes    — add 'Overdue' to status enum (auto-flagged by scheduler)
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Call log: track when follow-up was completed
        Schema::table('reception_call_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('reception_call_logs', 'follow_up_done_at')) {
                $table->dateTime('follow_up_done_at')->nullable()->after('follow_up_date')
                    ->comment('When the follow-up call was completed');
            }
        });

        // 2. Gate pass: add Overdue status for missed returns
        DB::statement("
            ALTER TABLE hostel_gate_passes
            MODIFY COLUMN status ENUM('Outside','Returned','Cancelled','Overdue')
            NOT NULL DEFAULT 'Outside'
        ");
    }

    public function down(): void
    {
        Schema::table('reception_call_logs', function (Blueprint $table) {
            $table->dropColumn('follow_up_done_at');
        });

        DB::statement("
            ALTER TABLE hostel_gate_passes
            MODIFY COLUMN status ENUM('Outside','Returned','Cancelled')
            NOT NULL DEFAULT 'Outside'
        ");
    }
};
