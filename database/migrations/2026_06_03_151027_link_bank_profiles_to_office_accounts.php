<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link the fee-collection bank profiles (QR shown to parents) to the
 * canonical cash/bank registry (office_accounts). A fee paid into a bank
 * profile now lands in the SAME real account that Office Accounting and
 * Payroll use — one source of truth.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('bank_profiles', 'office_account_id')) {
                $table->unsignedBigInteger('office_account_id')->nullable()->after('account_number');
                $table->index('office_account_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bank_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('bank_profiles', 'office_account_id')) {
                $table->dropIndex(['office_account_id']);
                $table->dropColumn('office_account_id');
            }
        });
    }
};
