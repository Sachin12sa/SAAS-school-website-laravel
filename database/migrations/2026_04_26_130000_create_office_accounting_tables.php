<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('account_name');
            $table->string('account_number')->nullable();
            $table->text('description')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->string('qr_code')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('office_voucher_heads', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->enum('type', ['income', 'expense']);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('office_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('office_account_id');
            $table->unsignedBigInteger('office_voucher_head_id');
            $table->enum('type', ['deposit', 'expense']);
            $table->string('ref_no')->nullable();
            $table->text('description')->nullable();
            $table->string('pay_via')->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2)->default(0);
            $table->date('transaction_date');
            $table->string('attachment')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_transactions');
        Schema::dropIfExists('office_voucher_heads');
        Schema::dropIfExists('office_accounts');
    }
};
