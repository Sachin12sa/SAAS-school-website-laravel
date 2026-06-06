<?php

use App\Models\Finance\ChartOfAccount;
use App\Models\OfficeAccount;
use App\Models\OfficeVoucherHead;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — bridge the single-entry office accounting to the double-entry GL.
 *
 * Each office cash/bank account maps to a GL asset account (Cash 1000 / Bank 1010).
 * Each voucher head (income/expense category) maps to a GL revenue/expense account.
 *
 * This lets every office transaction post a balanced journal entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('office_accounts', 'chart_account_id')) {
                $table->unsignedBigInteger('chart_account_id')->nullable()->after('account_number');
            }
        });

        Schema::table('office_voucher_heads', function (Blueprint $table) {
            if (!Schema::hasColumn('office_voucher_heads', 'chart_account_id')) {
                $table->unsignedBigInteger('chart_account_id')->nullable()->after('type');
            }
        });

        // Backfill mappings per tenant (tenant-scoped).
        foreach (\App\Models\Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);

                $cash = ChartOfAccount::where('code', '1000')->value('id');
                $bank = ChartOfAccount::where('code', '1010')->value('id');
                $defaultIncome  = ChartOfAccount::where('code', '4900')->value('id'); // Other Income
                $defaultExpense = ChartOfAccount::where('code', '5900')->value('id'); // Other Expense

                // Office accounts → Bank if it has an account number, else Cash.
                OfficeAccount::whereNull('chart_account_id')->get()->each(function ($acc) use ($cash, $bank) {
                    $acc->chart_account_id = !empty($acc->account_number) ? ($bank ?? $cash) : $cash;
                    $acc->save();
                });

                // Voucher heads → default GL account by type (admin can remap later).
                OfficeVoucherHead::whereNull('chart_account_id')->get()->each(function ($head) use ($defaultIncome, $defaultExpense) {
                    $head->chart_account_id = $head->type === 'income' ? $defaultIncome : $defaultExpense;
                    $head->save();
                });
            } catch (\Throwable $e) {
                // skip tenant on error
            } finally {
                tenancy()->end();
            }
        }
    }

    public function down(): void
    {
        Schema::table('office_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('office_accounts', 'chart_account_id')) {
                $table->dropColumn('chart_account_id');
            }
        });
        Schema::table('office_voucher_heads', function (Blueprint $table) {
            if (Schema::hasColumn('office_voucher_heads', 'chart_account_id')) {
                $table->dropColumn('chart_account_id');
            }
        });
    }
};
