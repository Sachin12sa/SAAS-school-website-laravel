<?php

namespace App\Console\Commands;

use App\Models\InventoryPurchase;
use App\Models\InventorySale;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use App\Models\Tenant;
use App\Services\Finance\LedgerPostingService;
use Illuminate\Console\Command;

/**
 * finance:backfill-ledger
 *
 * Posts journal entries for historical records that pre-date Phase 2:
 *   - manual office transactions (income/expense)
 *   - paid staff payslips
 *   - inventory purchases & sales
 *
 * Idempotent: records already linked to a journal entry are skipped.
 */
class BackfillGeneralLedger extends Command
{
    protected $signature = 'finance:backfill-ledger {--tenant= : Limit to one tenant UUID} {--dry-run}';
    protected $description = 'Post historical office/payroll/inventory records into the General Ledger';

    public function handle(LedgerPostingService $poster): int
    {
        $dry = $this->option('dry-run');
        $tenants = $this->option('tenant')
            ? Tenant::where('id', $this->option('tenant'))->get()
            : Tenant::all();

        $grand = ['office' => 0, 'payroll' => 0, 'inv_buy' => 0, 'inv_sell' => 0];

        foreach ($tenants as $tenant) {
            $this->line("→ {$tenant->name}");
            try {
                tenancy()->initialize($tenant);
                $c = ['office' => 0, 'payroll' => 0, 'inv_buy' => 0, 'inv_sell' => 0];

                // Office transactions that carry a voucher head
                OfficeTransaction::with(['account', 'voucherHead'])
                    ->whereNotNull('office_voucher_head_id')
                    ->get()
                    ->each(function ($txn) use ($poster, &$c, $dry) {
                        if ($dry) { $c['office']++; return; }
                        $je = $txn->type === 'deposit'
                            ? $poster->postOfficeIncome($txn)
                            : $poster->postOfficeExpense($txn);
                        if ($je) $c['office']++;
                    });

                // Paid payslips
                StaffPayslip::where('status', 'paid')->get()->each(function ($p) use ($poster, &$c, $dry) {
                    if ($dry) { $c['payroll']++; return; }
                    if ($poster->postSalaryPayment($p)) $c['payroll']++;
                });

                // Inventory purchases
                InventoryPurchase::where('paid_amount', '>', 0)->get()->each(function ($pur) use ($poster, &$c, $dry) {
                    if ($dry) { $c['inv_buy']++; return; }
                    if ($poster->postInventoryPurchase($pur)) $c['inv_buy']++;
                });

                // Inventory sales
                InventorySale::where('paid_amount', '>', 0)->get()->each(function ($sale) use ($poster, &$c, $dry) {
                    if ($dry) { $c['inv_sell']++; return; }
                    if ($poster->postInventorySale($sale)) $c['inv_sell']++;
                });

                $this->line("   office:{$c['office']} payroll:{$c['payroll']} inv-buy:{$c['inv_buy']} inv-sell:{$c['inv_sell']}");
                foreach ($c as $k => $v) $grand[$k] += $v;
            } catch (\Throwable $e) {
                $this->error('   Failed: ' . $e->getMessage());
            } finally {
                tenancy()->end();
            }
        }

        $this->newLine();
        $verb = $dry ? 'Would post' : 'Posted';
        $this->info("{$verb}: {$grand['office']} office, {$grand['payroll']} payroll, {$grand['inv_buy']} purchases, {$grand['inv_sell']} sales.");
        return 0;
    }
}
