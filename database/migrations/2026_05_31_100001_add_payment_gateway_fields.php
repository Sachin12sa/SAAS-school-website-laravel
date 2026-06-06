<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment gateway integration fields:
 * 1. student_fees   — add gateway_pidx (Khalti), gateway_status, gateway_paid_at
 * 2. fee_payments   — add idempotency_key (prevents duplicate submissions)
 * 3. fee_credit_notes — new table for reversals (replaces hard-delete)
 * 4. fee_arrears_snapshots — tracks carried-forward balances per billing period
 * 5. scholarships — formal scholarship/discount registry
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. student_fees: gateway fields ──────────────────────────────────
        Schema::table('student_fees', function (Blueprint $table) {
            if (! Schema::hasColumn('student_fees', 'gateway_pidx')) {
                $table->string('gateway_pidx', 100)->nullable()->after('transaction_id')
                    ->comment('Khalti pidx / eSewa ref_id');
                $table->string('gateway_provider', 20)->nullable()->after('gateway_pidx')
                    ->comment('khalti | esewa | stripe');
                $table->dateTime('gateway_paid_at')->nullable()->after('gateway_provider');
            }
        });

        // ── 2. fee_payments: idempotency key ─────────────────────────────────
        Schema::table('fee_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('fee_payments', 'idempotency_key')) {
                $table->string('idempotency_key', 100)->nullable()->after('receipt_no')
                    ->comment('Unique key per payment submission — prevents duplicate processing');
                $table->index(['idempotency_key'], 'fp_idempotency_idx');
            }
        });

        // ── 3. fee_credit_notes — formal reversal / correction entries ────────
        if (! Schema::hasTable('fee_credit_notes')) {
            Schema::create('fee_credit_notes', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('credit_note_no', 30)->unique();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('original_fee_id')
                    ->comment('The student_fee being reversed');
                $table->decimal('reversal_amount', 10, 2);
                $table->string('reason', 500);
                $table->string('type', 30)->default('reversal')
                    ->comment('reversal | correction | overpayment | scholarship');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id'], 'cn_tenant_student_idx');
            });
        }

        // ── 4. scholarships registry ─────────────────────────────────────────
        if (! Schema::hasTable('scholarships')) {
            Schema::create('scholarships', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->string('name', 150)
                    ->comment('e.g. "Government Scholarship", "Merit 50%", "Need-based Full Waiver"');
                $table->enum('discount_type', ['percent', 'flat']);
                $table->decimal('discount_value', 8, 2);
                $table->json('applicable_fee_types')->nullable()
                    ->comment('NULL = applies to all fee types; array of fee_type IDs = selective');
                $table->date('valid_from');
                $table->date('valid_until')->nullable();
                $table->enum('status', ['active', 'expired', 'suspended'])->default('active');
                $table->string('approved_by', 150)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id', 'status'], 'sc_tenant_student_idx');
            });
        }

        // ── 5. fee_arrears_snapshots ─────────────────────────────────────────
        if (! Schema::hasTable('fee_arrears_snapshots')) {
            Schema::create('fee_arrears_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->date('snapshot_date')
                    ->comment('The billing period this snapshot captures');
                $table->decimal('arrears_amount', 10, 2)->default(0)
                    ->comment('Total unpaid balance carried from previous periods');
                $table->json('unpaid_fee_ids')->nullable()
                    ->comment('The specific student_fee IDs contributing to arrears');
                $table->timestamps();

                $table->unique(['tenant_id', 'student_id', 'snapshot_date'], 'fas_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_arrears_snapshots');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('fee_credit_notes');
    }
};
