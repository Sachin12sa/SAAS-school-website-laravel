<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_adjustments', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_adjustments', 'staff_id')) {
                $table->unsignedBigInteger('staff_id')->nullable()->after('tenant_id');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'staff_contract_id')) {
                $table->unsignedBigInteger('staff_contract_id')->nullable()->after('staff_id');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'minutes')) {
                $table->integer('minutes')->default(0)->after('amount');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'period_start')) {
                $table->date('period_start')->nullable()->after('minutes');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'period_end')) {
                $table->date('period_end')->nullable()->after('period_start');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->after('status');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'staff_payslip_id')) {
                $table->unsignedBigInteger('staff_payslip_id')->nullable()->after('approval_status');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'source_record_type')) {
                $table->string('source_record_type')->nullable()->after('staff_payslip_id');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'source_record_id')) {
                $table->unsignedBigInteger('source_record_id')->nullable()->after('source_record_type');
            }
            if (! Schema::hasColumn('payroll_adjustments', 'remarks')) {
                $table->text('remarks')->nullable()->after('notes');
            }
        });

        DB::table('payroll_adjustments')->orderBy('id')->get()->each(function ($row) {
            $periodStart = null;
            $periodEnd = null;

            if (! empty($row->payroll_period) && preg_match('/^\d{4}-\d{2}$/', $row->payroll_period)) {
                $periodStart = $row->payroll_period.'-01';
                $periodEnd = date('Y-m-t', strtotime($periodStart));
            }

            DB::table('payroll_adjustments')->where('id', $row->id)->update([
                'staff_id' => $row->staff_id ?: $row->employee_id,
                'period_start' => $row->period_start ?: $periodStart,
                'period_end' => $row->period_end ?: $periodEnd,
                'approval_status' => $row->approval_status ?: (
                    in_array($row->status, ['approved', 'rejected'], true) ? $row->status : 'pending'
                ),
                'remarks' => $row->remarks ?: $row->notes,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('payroll_adjustments', function (Blueprint $table) {
            foreach ([
                'staff_id', 'staff_contract_id', 'minutes', 'period_start', 'period_end',
                'approval_status', 'staff_payslip_id', 'source_record_type', 'source_record_id', 'remarks',
            ] as $column) {
                if (Schema::hasColumn('payroll_adjustments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
