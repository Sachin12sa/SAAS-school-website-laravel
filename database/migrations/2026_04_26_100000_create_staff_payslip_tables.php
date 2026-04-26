<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_payslips', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->string('payslip_no');
            $table->unsignedSmallInteger('salary_year');
            $table->unsignedTinyInteger('salary_month');
            $table->date('salary_from')->nullable();
            $table->date('salary_to')->nullable();
            $table->date('payment_date')->nullable();
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('total_earnings', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->string('transaction_id')->nullable();
            $table->enum('status', ['draft', 'generated', 'paid', 'cancelled'])->default('generated');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'payslip_no']);
            $table->unique(['tenant_id', 'employee_id', 'salary_year', 'salary_month'], 'staff_payslip_employee_period_unique');
            $table->index(['tenant_id', 'employee_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'salary_year', 'salary_month']);
        });

        Schema::create('staff_payslip_items', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_payslip_id');
            $table->enum('type', ['earning', 'deduction']);
            $table->string('title');
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('staff_payslip_id')->references('id')->on('staff_payslips')->onDelete('cascade');
            $table->index(['tenant_id', 'staff_payslip_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_payslip_items');
        Schema::dropIfExists('staff_payslips');
    }
};
