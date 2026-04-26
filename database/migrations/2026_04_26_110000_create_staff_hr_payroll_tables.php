<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_salary_templates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('overtime_rate', 12, 2)->default(0);
            $table->decimal('total_allowances', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('staff_salary_template_items', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('staff_salary_template_id');
            $table->enum('type', ['allowance', 'deduction']);
            $table->string('title');
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign('staff_salary_template_id', 'ssti_template_fk')->references('id')->on('staff_salary_templates')->onDelete('cascade');
        });

        Schema::create('staff_salary_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('staff_salary_template_id');
            $table->date('effective_from')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'employee_id']);
        });

        Schema::create('staff_advance_salaries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedSmallInteger('deduct_year');
            $table->unsignedTinyInteger('deduct_month');
            $table->decimal('amount', 12, 2);
            $table->date('applied_on');
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'deduct_year', 'deduct_month']);
        });

        Schema::create('staff_leave_categories', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('role')->default('Employee');
            $table->unsignedInteger('days')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('staff_leave_applications', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('staff_leave_category_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('days')->default(1);
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->text('reason')->nullable();
            $table->text('comments')->nullable();
            $table->string('attachment')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'employee_id']);
        });

        Schema::create('staff_awards', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('employee_id');
            $table->string('award_name');
            $table->string('gift_item')->nullable();
            $table->decimal('cash_price', 12, 2)->default(0);
            $table->text('award_reason')->nullable();
            $table->date('given_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_awards');
        Schema::dropIfExists('staff_leave_applications');
        Schema::dropIfExists('staff_leave_categories');
        Schema::dropIfExists('staff_advance_salaries');
        Schema::dropIfExists('staff_salary_assignments');
        Schema::dropIfExists('staff_salary_template_items');
        Schema::dropIfExists('staff_salary_templates');
    }
};
