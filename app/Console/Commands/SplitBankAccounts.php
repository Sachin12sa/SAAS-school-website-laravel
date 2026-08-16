<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Finance\CashBankService;
use Illuminate\Console\Command;

/**
 * finance:split-bank-accounts
 *
 * Gives each office cash/bank account its OWN dedicated GL chart account,
 * splitting any that currently share a generic "Bank Account" line, and
 * re-points historical journal entries so per-bank balances are accurate.
 * Idempotent.
 */
class SplitBankAccounts extends Command
{
    protected $signature = 'finance:split-bank-accounts {--tenant= : Limit to one tenant UUID}';
    protected $description = 'Give each cash/bank account its own GL account and re-point history';

    public function handle(CashBankService $svc): int
    {
        $tenants = $this->option('tenant')
            ? Tenant::where('id', $this->option('tenant'))->get()
            : Tenant::all();

        $total = 0;
        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $n = $svc->splitSharedAccounts();
                $ob = $svc->postOpeningBalances();
                $this->line("→ {$tenant->name}: {$n} account(s) split, {$ob} opening balance(s) posted");
                $total += $n;
            } catch (\Throwable $e) {
                $this->error("  {$tenant->name}: " . $e->getMessage());
            } finally {
                tenancy()->end();
            }
        }

        $this->newLine();
        $this->info("Done. {$total} account(s) given dedicated GL accounts across all tenants.");
        return 0;
    }
}
