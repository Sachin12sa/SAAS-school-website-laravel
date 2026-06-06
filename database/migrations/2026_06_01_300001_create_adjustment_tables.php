<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advance_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->unsignedBigInteger('student_id');
            $table->decimal('deposit_amount', 12, 2);
            $table->decimal('applied_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->string('payment_method_key', 30)->default('cash');
            $table->unsignedBigInteger('bank_profile_id')->nullable();
            $table->string('reference_no')->nullable();
            $table->enum('status', ['held', 'partially_applied', 'fully_applied', 'refunded'])->default('held');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->date('payment_date');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('bank_profile_id')->references('id')->on('bank_profiles')->nullOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->index(['tenant_id', 'student_id'], 'ad_tenant_student');
            $table->index(['tenant_id', 'status'], 'ad_tenant_status');
        });

        Schema::create('advance_deposit_applications', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->foreignId('advance_deposit_id')->constrained('advance_deposits')->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->cascadeOnDelete();
            $table->decimal('applied_amount', 12, 2);
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->dateTime('applied_at');
            $table->timestamps();

            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->index(['tenant_id', 'advance_deposit_id'], 'ada_deposit');
        });

        Schema::create('fee_credit_notes_v2', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('credit_note_no', 30)->unique();
            $table->unsignedBigInteger('student_id');
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->restrictOnDelete();
            $table->unsignedBigInteger('fee_invoice_line_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->enum('type', ['overbilling', 'waiver', 'correction', 'other'])->default('correction');
            $table->enum('status', ['draft', 'approved', 'applied'])->default('draft');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('fee_invoice_line_id')->references('id')->on('fee_invoice_lines')->nullOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->index(['tenant_id', 'student_id'], 'fcn_tenant_student');
            $table->index(['tenant_id', 'status'], 'fcn_tenant_status');
        });

        Schema::create('fee_debit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('debit_note_no', 30)->unique();
            $table->unsignedBigInteger('student_id');
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('fee_type_id')->nullable();
            $table->string('description');
            $table->string('reason');
            $table->enum('status', ['draft', 'approved', 'applied'])->default('draft');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('fee_type_id')->references('id')->on('fee_types')->nullOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->index(['tenant_id', 'student_id'], 'fdn_tenant_student');
            $table->index(['tenant_id', 'status'], 'fdn_tenant_status');
        });

        Schema::create('bad_debt_records', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->unsignedBigInteger('student_id');
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->restrictOnDelete();
            $table->decimal('written_off_amount', 12, 2);
            $table->date('write_off_date');
            $table->string('reason');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->decimal('recovered_amount', 12, 2)->default(0);
            $table->unsignedBigInteger('recovery_journal_entry_id')->nullable();
            $table->enum('status', ['written_off', 'partially_recovered', 'fully_recovered'])->default('written_off');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->foreign('recovery_journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->index(['tenant_id', 'student_id'], 'bdr_tenant_student');
            $table->index(['tenant_id', 'status'], 'bdr_tenant_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bad_debt_records');
        Schema::dropIfExists('fee_debit_notes');
        Schema::dropIfExists('fee_credit_notes_v2');
        Schema::dropIfExists('advance_deposit_applications');
        Schema::dropIfExists('advance_deposits');
    }
};
