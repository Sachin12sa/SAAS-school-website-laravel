<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fee system schema upgrades:
 * 1. fee_payments     — add receipt_no (unique), collected_amount, notes
 * 2. student_fees     — add academic_session_id index, late_fee_applied, invoice_sent_at
 * 3. fee_types        — add late_fee_per_day, fee_category enum
 * 4. fee_group_items  — add unique(fee_group_id, fee_type_id)
 * 5. Create fee_refunds table
 * 6. Create coaching_fee_settings table
 * 7. Create canteen_wallets + canteen_transactions tables
 * 8. Create fee_invoices table (persistent invoice records)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. fee_payments: receipt_no already exists, add notes if missing ───
        Schema::table('fee_payments', function (Blueprint $table) {
            // receipt_no already exists from a prior migration
            // Add notes/additional fields if not present
            if (! Schema::hasColumn('fee_payments', 'notes')) {
                $table->text('notes')->nullable()->after('remarks');
            }
        });

        // ── 2. student_fees: add invoice tracking + fee group tracking ─────────
        Schema::table('student_fees', function (Blueprint $table) {
            // student_fees has no session_id column — use billing_period for session context
            if (! Schema::hasColumn('student_fees', 'academic_session_id')) {
                $table->unsignedBigInteger('academic_session_id')->nullable()->after('class_id');
                $table->index(['tenant_id', 'academic_session_id'], 'sf_tenant_session_idx');
            }
            if (! Schema::hasColumn('student_fees', 'late_fee_applied')) {
                $table->decimal('late_fee_applied', 8, 2)->default(0)->after('discount_value');
            }
            if (! Schema::hasColumn('student_fees', 'invoice_sent_at')) {
                $table->dateTime('invoice_sent_at')->nullable()->after('payment_date');
            }
            if (! Schema::hasColumn('student_fees', 'fee_group_id')) {
                $table->unsignedBigInteger('fee_group_id')->nullable()->after('fee_type_id')
                    ->comment('Source fee group — used for mass-update propagation');
                $table->index(['tenant_id', 'fee_group_id'], 'sf_tenant_group_idx');
            }
        });

        // ── 3. fee_types: add late_fee_per_day + category ────────────────────
        Schema::table('fee_types', function (Blueprint $table) {
            if (! Schema::hasColumn('fee_types', 'late_fee_per_day')) {
                $table->decimal('late_fee_per_day', 8, 2)->default(0)->after('amount');
            }
            if (! Schema::hasColumn('fee_types', 'fee_category')) {
                $table->string('fee_category', 30)->default('academic')->after('frequency')
                    ->comment('academic|transport|hostel|library|coaching|canteen|other');
            }
        });

        // ── 4. fee_group_items: unique per group+type ─────────────────────────
        Schema::table('fee_group_items', function (Blueprint $table) {
            $existing = DB::select("SHOW INDEX FROM fee_group_items WHERE Key_name = 'fgi_group_type_unique'");
            if (empty($existing)) {
                $table->unique(['fee_group_id', 'fee_type_id'], 'fgi_group_type_unique');
            }
        });

        // ── 5. Fee Refunds table ──────────────────────────────────────────────
        if (! Schema::hasTable('fee_refunds')) {
            Schema::create('fee_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('fee_payment_id')->nullable()
                    ->comment('Payment that is being refunded');
                $table->decimal('refund_amount', 10, 2);
                $table->string('refund_method', 30)->default('cash');
                $table->dateTime('refunded_at');
                $table->string('reason', 500)->nullable();
                $table->string('reference_no', 100)->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id']);
            });
        }

        // ── 6. Coaching Fee Settings ──────────────────────────────────────────
        if (! Schema::hasTable('coaching_fee_settings')) {
            Schema::create('coaching_fee_settings', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('coaching_type', 40)->default('school_coaching')
                    ->comment('school_coaching | external');
                $table->decimal('monthly_amount', 10, 2)->default(0);
                $table->string('billing_day', 5)->default('1')
                    ->comment('Day of month to generate bill (1-28)');
                $table->boolean('is_active')->default(true);
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'coaching_type'], 'coaching_tenant_type_unique');
            });
        }

        // ── 7. Canteen Wallets + Transactions ─────────────────────────────────
        if (! Schema::hasTable('canteen_wallets')) {
            Schema::create('canteen_wallets', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->decimal('balance', 10, 2)->default(0);
                $table->decimal('total_loaded', 10, 2)->default(0);
                $table->decimal('total_spent', 10, 2)->default(0);
                $table->timestamps();

                $table->unique(['tenant_id', 'student_id'], 'cw_tenant_student_unique');
            });
        }

        if (! Schema::hasTable('canteen_transactions')) {
            Schema::create('canteen_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('wallet_id')->nullable();
                $table->enum('type', ['load', 'debit', 'refund'])->default('debit');
                $table->decimal('amount', 8, 2);
                $table->decimal('balance_after', 10, 2)->default(0);
                $table->string('description', 255)->nullable();
                $table->string('payment_method', 30)->nullable();
                $table->date('transaction_date');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id', 'transaction_date'], 'ct_tenant_student_date_idx');
            });
        }

        // ── 8. Fee Invoices (persistent invoice records) ──────────────────────
        if (! Schema::hasTable('fee_invoices')) {
            Schema::create('fee_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('invoice_no', 30)->unique();
                $table->unsignedBigInteger('student_id');
                $table->json('fee_ids')
                    ->comment('Array of student_fee IDs included in this invoice');
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('net_amount', 10, 2)->default(0);
                $table->string('status', 20)->default('unpaid')
                    ->comment('unpaid | partial | paid | cancelled');
                $table->dateTime('sent_at')->nullable();
                $table->string('sent_via', 30)->nullable()
                    ->comment('email | sms | whatsapp');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->dateTime('due_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id'], 'fi_tenant_student_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('canteen_transactions');
        Schema::dropIfExists('canteen_wallets');
        Schema::dropIfExists('coaching_fee_settings');
        Schema::dropIfExists('fee_refunds');
    }
};
