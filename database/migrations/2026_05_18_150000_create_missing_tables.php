<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates all tables that were referenced by models/controllers but had no migration.
 *
 * Tables created here:
 *  - teacher_websites          (public school website teacher profiles)
 *  - payroll_tax_configs       (income tax slab configuration per fiscal year)
 *  - payroll_attendance_locks  (lock attendance for a given period before payroll)
 *  - staff_loans               (employee loan records)
 *  - staff_loan_repayments     (EMI repayment ledger)
 *  - staff_health_records      (staff medical records)
 *  - student_health_records    (student medical records)
 *  - clinic_visits             (clinic visit log)
 *  - vaccination_records       (student/staff vaccination log)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Teacher Website Profiles ──────────────────────────────────
        if (! Schema::hasTable('teacher_websites')) {
            Schema::create('teacher_websites', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('name', 120);
                $table->string('designation', 120)->nullable();
                $table->string('department', 120)->nullable();
                $table->text('bio')->nullable();
                $table->string('photo', 255)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('facebook', 255)->nullable();
                $table->string('twitter', 255)->nullable();
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['tenant_id', 'is_featured']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Payroll: Tax Config ───────────────────────────────────────
        if (! Schema::hasTable('payroll_tax_configs')) {
            Schema::create('payroll_tax_configs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('fiscal_year', 20);          // e.g. "2081/82"
                // Values match PayrollTaxConfigController validation + PayrollTaxService
                $table->enum('gender', ['male', 'female', 'other', 'any'])->default('any');
                $table->enum('marital_status', ['single', 'couple', 'any'])->default('any');
                $table->decimal('slab_min', 14, 2)->default(0);
                $table->decimal('slab_max', 14, 2)->nullable();   // null = unlimited
                $table->decimal('rate', 6, 4)->default(0);         // e.g. 0.1000 = 10 %
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'fiscal_year', 'is_active']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Payroll: Attendance Lock ──────────────────────────────────
        if (! Schema::hasTable('payroll_attendance_locks')) {
            Schema::create('payroll_attendance_locks', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');   // 1–12
                $table->boolean('is_locked')->default(true);
                $table->unsignedBigInteger('locked_by')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'year', 'month']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Staff Loans ───────────────────────────────────────────────
        if (! Schema::hasTable('staff_loans')) {
            Schema::create('staff_loans', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('loan_amount', 14, 2);
                $table->decimal('interest_rate', 6, 4)->default(0);
                $table->decimal('total_amount', 14, 2);
                $table->decimal('emi_amount', 14, 2)->default(0);
                $table->date('disbursed_date')->nullable();
                $table->text('purpose')->nullable();
                $table->decimal('remaining_balance', 14, 2)->default(0);
                $table->decimal('total_paid', 14, 2)->default(0);
                $table->enum('status', ['active', 'completed', 'defaulted'])->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'employee_id', 'status']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Staff Loan Repayments ─────────────────────────────────────
        if (! Schema::hasTable('staff_loan_repayments')) {
            Schema::create('staff_loan_repayments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('staff_loan_id')->constrained('staff_loans')->cascadeOnDelete();
                $table->decimal('amount', 14, 2);
                $table->date('repayment_date');
                $table->string('remarks', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'staff_loan_id']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Health: Staff Health Records ──────────────────────────────
        // Columns mirror App\Models\StaffHealthRecord + HealthService::saveStaffRecord()
        if (! Schema::hasTable('staff_health_records')) {
            Schema::create('staff_health_records', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
                $table->string('blood_group', 10)->nullable();
                $table->decimal('height', 6, 2)->nullable();
                $table->decimal('weight', 6, 2)->nullable();
                $table->decimal('bmi', 5, 2)->nullable();
                $table->string('vision_left', 20)->nullable();
                $table->string('vision_right', 20)->nullable();
                $table->string('allergies', 255)->nullable();
                $table->string('chronic_conditions', 255)->nullable();
                $table->string('physical_disability', 255)->nullable();
                $table->string('emergency_contact_name', 120)->nullable();
                $table->string('emergency_contact_phone', 30)->nullable();
                $table->string('emergency_contact_relation', 50)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('examined_by')->nullable();
                $table->date('examined_date')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                // updateOrCreate(['staff_id' => …]) → one record per staff per tenant
                $table->unique(['tenant_id', 'staff_id']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Health: Student Health Records ────────────────────────────
        // Columns mirror App\Models\StudentHealthRecord + HealthService::saveStudentRecord()
        if (! Schema::hasTable('student_health_records')) {
            Schema::create('student_health_records', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('academic_session_id')->nullable();
                $table->string('blood_group', 10)->nullable();
                $table->decimal('height', 6, 2)->nullable();
                $table->decimal('weight', 6, 2)->nullable();
                $table->decimal('bmi', 5, 2)->nullable();
                $table->string('vision_left', 20)->nullable();
                $table->string('vision_right', 20)->nullable();
                $table->string('hearing_left', 20)->nullable();
                $table->string('hearing_right', 20)->nullable();
                $table->string('dental_status', 100)->nullable();
                $table->string('allergies', 255)->nullable();
                $table->string('chronic_conditions', 255)->nullable();
                $table->string('physical_disability', 255)->nullable();
                $table->string('emergency_contact_name', 120)->nullable();
                $table->string('emergency_contact_phone', 30)->nullable();
                $table->string('emergency_contact_relation', 50)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('examined_by')->nullable();
                $table->date('examined_date')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                // updateOrCreate(['student_id' => …]) → one record per student per tenant
                $table->unique(['tenant_id', 'student_id']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Health: Clinic Visits ─────────────────────────────────────
        // Columns mirror App\Models\ClinicVisit + HealthService::createClinicVisit()
        // (vital_alert / vital_alert_note are added later by 2026_05_31_700001)
        if (! Schema::hasTable('clinic_visits')) {
            Schema::create('clinic_visits', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
                $table->enum('person_type', ['student', 'staff'])->default('student');
                $table->date('visit_date');
                $table->time('visit_time')->nullable();
                $table->string('complaint', 255)->nullable();
                $table->decimal('temperature', 4, 1)->nullable();
                $table->unsignedSmallInteger('pulse')->nullable();
                $table->string('blood_pressure', 20)->nullable();
                $table->text('treatment_given')->nullable();
                $table->text('medicines_given')->nullable();
                $table->boolean('rest_given')->default(false);
                $table->boolean('referred')->default(false);
                $table->string('referred_to', 150)->nullable();
                $table->date('follow_up_date')->nullable();
                $table->text('follow_up_notes')->nullable();
                $table->string('status', 30)->default('treated');
                $table->unsignedBigInteger('examined_by')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'person_id', 'visit_date']);
                $table->index(['tenant_id', 'visit_date']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // ── Health: Vaccination Records ───────────────────────────────
        // Columns mirror App\Models\VaccinationRecord + HealthService::createVaccinationRecord()
        if (! Schema::hasTable('vaccination_records')) {
            Schema::create('vaccination_records', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
                $table->enum('person_type', ['student', 'staff'])->default('student');
                $table->string('vaccine_name', 150);
                $table->unsignedTinyInteger('dose_number')->default(1);
                $table->string('dose_label', 50)->nullable();
                $table->date('administered_date')->nullable();
                $table->string('administered_by', 150)->nullable();
                $table->string('batch_no', 80)->nullable();
                $table->date('next_due_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'person_id']);
                $table->index(['tenant_id', 'status', 'next_due_date']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccination_records');
        Schema::dropIfExists('clinic_visits');
        Schema::dropIfExists('student_health_records');
        Schema::dropIfExists('staff_health_records');
        Schema::dropIfExists('staff_loan_repayments');
        Schema::dropIfExists('staff_loans');
        Schema::dropIfExists('payroll_attendance_locks');
        Schema::dropIfExists('payroll_tax_configs');
        Schema::dropIfExists('teacher_websites');
    }
};
