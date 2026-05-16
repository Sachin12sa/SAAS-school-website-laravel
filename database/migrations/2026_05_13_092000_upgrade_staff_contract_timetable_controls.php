<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_slots', function (Blueprint $table) {
            if (! Schema::hasColumn('time_slots', 'day_type')) {
                $table->enum('day_type', ['normal', 'friday', 'exam'])->default('normal')->after('name');
                $table->index(['tenant_id', 'day_type', 'is_active'], 'time_slots_day_type_idx');
            }
        });

        Schema::table('substitute_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('substitute_assignments', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('created_by');
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            }
        });

        Schema::table('payroll_adjustments', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_adjustments', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('status');
                $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
                $table->index(['tenant_id', 'approval_status', 'status'], 'payroll_adjustments_approval_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_adjustments', function (Blueprint $table) {
            if (Schema::hasColumn('payroll_adjustments', 'approval_status')) {
                $table->dropForeign(['approved_by']);
                $table->dropIndex('payroll_adjustments_approval_idx');
                $table->dropColumn(['approval_status', 'approved_by', 'approved_at']);
            }
        });

        Schema::table('substitute_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('substitute_assignments', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn(['approved_by', 'approved_at']);
            }
        });

        Schema::table('time_slots', function (Blueprint $table) {
            if (Schema::hasColumn('time_slots', 'day_type')) {
                $table->dropIndex('time_slots_day_type_idx');
                $table->dropColumn('day_type');
            }
        });
    }
};
