<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_fee_collections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('bus_id');
            $table->unsignedBigInteger('bus_route_id');
            $table->unsignedBigInteger('bus_allotment_id')->nullable();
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
            $table->foreign('bus_id')->references('id')->on('buses')->cascadeOnDelete();
            $table->foreign('bus_route_id')->references('id')->on('bus_routes')->cascadeOnDelete();
            $table->foreign('bus_allotment_id')->references('id')->on('bus_allotments')->nullOnDelete();
            $table->foreign('collected_by')->references('id')->on('users')->nullOnDelete();

            // Unique: one invoice per student per month per route
            $table->unique(['tenant_id', 'student_id', 'billing_month', 'bus_route_id'], 'transport_fee_student_month_route_unique');

            // Indexes
            $table->index(['tenant_id', 'billing_month', 'status']);
            $table->index(['tenant_id', 'bus_id', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_fee_collections');
    }
};
