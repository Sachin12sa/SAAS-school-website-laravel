<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Fee Types ──────────────────────────────────────────────────────
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->decimal('amount', 12, 2)->default(0);
            $table->enum('frequency', ['monthly', 'quarterly', 'yearly', 'one_time'])->default('yearly');
            $table->text('description')->nullable();
            $table->tinyInteger('status')->default(1);       // 1=active 0=inactive
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete']);
        });

        // ── Fee Groups ─────────────────────────────────────────────────────
        Schema::create('fee_groups', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete']);
        });

        // ── Fee Group Items (fee_types inside a group, with custom due_date/amount) ─
        Schema::create('fee_group_items', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('fee_group_id');
            $table->unsignedBigInteger('fee_type_id');
            $table->date('due_date')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('fee_group_id')->references('id')->on('fee_groups')->onDelete('cascade');
            $table->foreign('fee_type_id')->references('id')->on('fee_types')->onDelete('cascade');
        });

        // ── Student Fees (fee assignments per student) ─────────────────────
        Schema::create('student_fees', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('fee_type_id');
            $table->decimal('amount', 12, 2);                // gross amount
            $table->string('discount_type')->nullable();     // percent / flat
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->decimal('final_amount', 12, 2);          // after discount
            $table->date('due_date')->nullable();
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->enum('status', ['pending', 'partial', 'paid'])->default('pending');
            $table->date('payment_date')->nullable();
            $table->string('payment_method')->nullable();    // cash/bank/online
            $table->string('transaction_id')->nullable();
            $table->text('remarks')->nullable();
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'student_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'is_delete']);
        });

        // ── Fee Payments (partial payment ledger per student_fee) ──────────
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_fee_id');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method')->nullable();
            $table->date('payment_date');
            $table->string('transaction_id')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->timestamps();

            $table->foreign('student_fee_id')->references('id')->on('student_fees')->onDelete('cascade');
            $table->index(['tenant_id', 'student_fee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('student_fees');
        Schema::dropIfExists('fee_group_items');
        Schema::dropIfExists('fee_groups');
        Schema::dropIfExists('fee_types');
    }
};
