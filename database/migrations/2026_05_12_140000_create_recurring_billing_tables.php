<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_billing_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('module', 40)->index();
            $table->string('title');
            $table->enum('billable_type', ['student', 'employee']);
            $table->unsignedBigInteger('billable_id')->index();
            $table->unsignedBigInteger('fee_type_id')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->enum('frequency', ['monthly', 'quarterly', 'yearly', 'one_time'])->default('monthly');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('due_day')->default(1);
            $table->date('next_run_date')->nullable()->index();
            $table->enum('status', ['active', 'paused', 'ended'])->default('active')->index();
            $table->string('source_type', 80)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('fee_type_id')->references('id')->on('fee_types')->nullOnDelete();
            $table->index(['tenant_id', 'module', 'status']);
            $table->index(['tenant_id', 'source_type', 'source_id'], 'rbs_source_idx');
        });

        Schema::create('recurring_billing_runs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('recurring_billing_schedule_id')->constrained('recurring_billing_schedules')->cascadeOnDelete();
            $table->date('billing_period');
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('student_fee_id')->nullable();
            $table->unsignedBigInteger('staff_payslip_id')->nullable();
            $table->enum('status', ['generated', 'skipped', 'failed'])->default('generated');
            $table->string('message')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('student_fee_id')->references('id')->on('student_fees')->nullOnDelete();
            $table->foreign('staff_payslip_id')->references('id')->on('staff_payslips')->nullOnDelete();
            $table->unique(['tenant_id', 'recurring_billing_schedule_id', 'billing_period'], 'rbr_schedule_period_unique');
            $table->index(['tenant_id', 'billing_period', 'status']);
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->unsignedBigInteger('recurring_billing_schedule_id')->nullable()->after('fee_type_id');
            $table->string('source_type', 80)->nullable()->after('recurring_billing_schedule_id');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->date('billing_period')->nullable()->after('source_id');

            $table->foreign('recurring_billing_schedule_id', 'sf_recurring_schedule_fk')
                ->references('id')->on('recurring_billing_schedules')->nullOnDelete();
            $table->index(['tenant_id', 'source_type', 'source_id'], 'student_fees_source_idx');
            $table->index(['tenant_id', 'billing_period'], 'student_fees_billing_period_idx');
        });

        Schema::table('hostel_fee_collections', function (Blueprint $table) {
            $table->unsignedBigInteger('student_fee_id')->nullable()->after('hostel_allotment_id');
            $table->unsignedBigInteger('recurring_billing_schedule_id')->nullable()->after('student_fee_id');

            $table->foreign('student_fee_id')->references('id')->on('student_fees')->nullOnDelete();
            $table->foreign('recurring_billing_schedule_id', 'hfc_recurring_schedule_fk')
                ->references('id')->on('recurring_billing_schedules')->nullOnDelete();
        });

        Schema::table('transport_fee_collections', function (Blueprint $table) {
            $table->unsignedBigInteger('student_fee_id')->nullable()->after('bus_allotment_id');
            $table->unsignedBigInteger('recurring_billing_schedule_id')->nullable()->after('student_fee_id');

            $table->foreign('student_fee_id')->references('id')->on('student_fees')->nullOnDelete();
            $table->foreign('recurring_billing_schedule_id', 'tfc_recurring_schedule_fk')
                ->references('id')->on('recurring_billing_schedules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transport_fee_collections', function (Blueprint $table) {
            $table->dropForeign('tfc_recurring_schedule_fk');
            $table->dropForeign(['student_fee_id']);
            $table->dropColumn(['student_fee_id', 'recurring_billing_schedule_id']);
        });

        Schema::table('hostel_fee_collections', function (Blueprint $table) {
            $table->dropForeign('hfc_recurring_schedule_fk');
            $table->dropForeign(['student_fee_id']);
            $table->dropColumn(['student_fee_id', 'recurring_billing_schedule_id']);
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropForeign('sf_recurring_schedule_fk');
            $table->dropIndex('student_fees_source_idx');
            $table->dropIndex('student_fees_billing_period_idx');
            $table->dropColumn(['recurring_billing_schedule_id', 'source_type', 'source_id', 'billing_period']);
        });

        Schema::dropIfExists('recurring_billing_runs');
        Schema::dropIfExists('recurring_billing_schedules');
    }
};
