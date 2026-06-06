<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoices_v2', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('invoice_no', 50)->unique();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $table->foreignId('payment_period_id')->nullable()->constrained('payment_periods')->nullOnDelete();
            $table->enum('status', ['draft', 'published', 'partial', 'paid', 'cancelled', 'void'])->default('draft');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();

            $table->index(['tenant_id', 'student_id'], 'fiv2_tenant_student');
            $table->index(['tenant_id', 'status'], 'fiv2_tenant_status');
            $table->index(['tenant_id', 'academic_session_id'], 'fiv2_tenant_session');
            $table->index(['tenant_id', 'due_date'], 'fiv2_tenant_due');
        });

        Schema::create('fee_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->cascadeOnDelete();
            $table->unsignedBigInteger('fee_type_id')->nullable();
            $table->string('description');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_amount', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->enum('line_type', ['regular', 'additional', 'custom', 'opening_balance', 'late_fee'])->default('regular');
            $table->foreignId('payment_period_id')->nullable()->constrained('payment_periods')->nullOnDelete();
            $table->timestamps();

            $table->foreign('fee_type_id')->references('id')->on('fee_types')->nullOnDelete();
            $table->index(['tenant_id', 'fee_invoice_id'], 'fil_tenant_invoice');
        });

        Schema::create('fee_payments_v2', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('receipt_no', 50)->unique();
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices_v2')->restrictOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method_key', 30);
            $table->unsignedBigInteger('bank_profile_id')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->string('gateway_pidx')->nullable()->unique();
            $table->string('gateway_provider', 20)->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->date('payment_date');
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('bank_profile_id')->references('id')->on('bank_profiles')->nullOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();

            $table->index(['tenant_id', 'student_id'], 'fpv2_tenant_student');
            $table->index(['tenant_id', 'fee_invoice_id'], 'fpv2_tenant_invoice');
            $table->index(['tenant_id', 'payment_date'], 'fpv2_tenant_date');
            $table->index('idempotency_key');
        });

        Schema::create('fee_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->foreignId('fee_payment_id')->constrained('fee_payments_v2')->cascadeOnDelete();
            $table->foreignId('fee_invoice_line_id')->constrained('fee_invoice_lines')->cascadeOnDelete();
            $table->decimal('allocated_amount', 12, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'fee_payment_id'], 'fpa_tenant_payment');
        });

        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->enum('template_type', ['invoice', 'receipt', 'statement', 'credit_note', 'debit_note']);
            $table->string('name');
            $table->json('layout_config')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'template_type', 'is_default'], 'dt_tenant_type_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('fee_payment_allocations');
        Schema::dropIfExists('fee_payments_v2');
        Schema::dropIfExists('fee_invoice_lines');
        Schema::dropIfExists('fee_invoices_v2');
    }
};
