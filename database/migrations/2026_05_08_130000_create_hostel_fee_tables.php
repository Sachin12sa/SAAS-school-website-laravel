<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_fee_collections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('hostel_id');
            $table->unsignedBigInteger('hostel_allotment_id')->nullable();
            $table->date('billing_month');
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->enum('status', ['pending', 'partial', 'paid', 'waived'])->default('pending');
            $table->date('payment_date')->nullable();
            $table->enum('payment_method', ['cash', 'bank', 'cheque', 'online'])->nullable();
            $table->string('receipt_no')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('hostel_id')->references('id')->on('hostels')->cascadeOnDelete();
            $table->foreign('hostel_allotment_id')->references('id')->on('hostel_allotments')->nullOnDelete();
            $table->foreign('collected_by')->references('id')->on('users')->nullOnDelete();

            // Unique: one invoice per student per month
            $table->unique(['tenant_id', 'student_id', 'billing_month'], 'hostel_fee_student_month_unique');

            // Indexes for common queries
            $table->index(['tenant_id', 'billing_month', 'status']);
            $table->index(['tenant_id', 'hostel_id', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_fee_collections');
    }
};
