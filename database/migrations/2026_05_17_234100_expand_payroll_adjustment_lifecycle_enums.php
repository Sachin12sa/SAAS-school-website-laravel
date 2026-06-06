<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payroll_adjustments')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payroll_adjustments MODIFY source ENUM('manual','timetable','attendance','festival_bonus','contract_delta','overtime','duty','leave','substitution') NOT NULL DEFAULT 'manual'");
            DB::statement("ALTER TABLE payroll_adjustments MODIFY status ENUM('pending','approved','rejected','processed','cancelled') NOT NULL DEFAULT 'pending'");
        }

        DB::table('payroll_adjustments')
            ->where('status', 'approved')
            ->update(['status' => 'pending', 'approval_status' => 'approved']);

        DB::table('payroll_adjustments')
            ->where('status', 'rejected')
            ->update(['status' => 'cancelled', 'approval_status' => 'rejected']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('payroll_adjustments') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE payroll_adjustments MODIFY source ENUM('manual','timetable','attendance','festival_bonus') NOT NULL DEFAULT 'manual'");
        DB::statement("ALTER TABLE payroll_adjustments MODIFY status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
    }
};
