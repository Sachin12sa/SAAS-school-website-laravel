<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Console\Command;

/**
 * finance:seed-coa  — seed the full (expanded) chart of accounts into
 * every tenant. Idempotent: existing account codes are skipped, only
 * the new expense/income/asset/liability accounts are added.
 */
class SeedExpandedCoa extends Command
{
    protected $signature = 'finance:seed-coa {--tenant= : Limit to one tenant UUID}';
    protected $description = 'Seed the full expanded Chart of Accounts into all tenants (idempotent)';

    public function handle(): int
    {
        $tenants = $this->option('tenant')
            ? Tenant::where('id', $this->option('tenant'))->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return 1;
        }

        foreach ($tenants as $tenant) {
            $this->line("→ {$tenant->name}");
            try {
                tenancy()->initialize($tenant);
                (new ChartOfAccountsSeeder())->setCommand($this)->run();
            } catch (\Throwable $e) {
                $this->error('  Failed: ' . $e->getMessage());
            } finally {
                tenancy()->end();
            }
        }

        $this->newLine();
        $this->info('Done. Full chart of accounts is now available in all tenants.');
        return 0;
    }
}
