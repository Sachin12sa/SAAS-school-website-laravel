<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_id');
            $table->enum('employment_type', ['full_time', 'part_time', 'hourly', 'visiting'])->default('full_time');
            $table->enum('payroll_mode', ['fixed', 'pro_rata', 'hourly'])->default('fixed');
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->unsignedInteger('target_minutes_per_week')->default(0);
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->unsignedTinyInteger('working_days_count')->nullable();
            $table->decimal('overtime_multiplier', 5, 2)->default(1);
            $table->enum('status', ['active', 'paused', 'ended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('staff_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['tenant_id', 'staff_id', 'status']);
            $table->index(['tenant_id', 'employment_type', 'payroll_mode']);
        });

        Schema::create('staff_availabilities', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_id');
            $table->foreignId('week_id')->constrained('weeks')->cascadeOnDelete();
            $table->boolean('is_available')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedTinyInteger('max_periods_per_day')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('staff_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['tenant_id', 'staff_id', 'week_id'], 'staff_availability_unique');
            $table->index(['tenant_id', 'week_id', 'is_available']);
        });

        Schema::create('staff_duties', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('title');
            $table->enum('duty_type', ['gate', 'exam_invigilation', 'hostel', 'transport', 'administrative', 'other'])->default('other');
            $table->date('duty_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->decimal('workload_weight', 5, 2)->default(1);
            $table->decimal('payable_amount', 12, 2)->default(0);
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->nullableMorphs('source');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('staff_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('assigned_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['tenant_id', 'staff_id', 'duty_date']);
            $table->index(['tenant_id', 'duty_type', 'status']);
        });

        Schema::create('payroll_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('staff_contract_id')->nullable();
            $table->enum('type', ['earning', 'deduction']);
            $table->enum('source', ['contract_delta', 'overtime', 'duty', 'manual', 'leave', 'substitution'])->default('manual');
            $table->string('title');
            $table->decimal('amount', 12, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->enum('status', ['pending', 'processed', 'cancelled'])->default('pending');
            $table->unsignedBigInteger('staff_payslip_id')->nullable();
            $table->nullableMorphs('source_record');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('staff_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('staff_contract_id')->references('id')->on('staff_contracts')->nullOnDelete();
            $table->foreign('staff_payslip_id')->references('id')->on('staff_payslips')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['tenant_id', 'staff_id', 'status']);
            $table->index(['tenant_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('staff_duties');
        Schema::dropIfExists('staff_availabilities');
        Schema::dropIfExists('staff_contracts');
    }
};
