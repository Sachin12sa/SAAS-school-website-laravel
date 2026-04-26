<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_payslips', function (Blueprint $table) {
            $table->unsignedBigInteger('staff_salary_template_id')->nullable()->after('employee_id');
            $table->decimal('overtime_hours', 8, 2)->default(0)->after('basic_salary');
            $table->decimal('overtime_amount', 12, 2)->default(0)->after('overtime_hours');
            $table->decimal('advance_deduction', 12, 2)->default(0)->after('total_deductions');
        });
    }

    public function down(): void
    {
        Schema::table('staff_payslips', function (Blueprint $table) {
            $table->dropColumn(['staff_salary_template_id', 'overtime_hours', 'overtime_amount', 'advance_deduction']);
        });
    }
};
