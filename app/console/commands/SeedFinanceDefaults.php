<?php

namespace App\Console\Commands;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\FeeConfig;
use App\Models\Tenant;
use App\Services\Finance\FeeConfigService;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Console\Command;

class SeedFinanceDefaults extends Command
{
    protected $signature   = 'finance:seed-defaults {--tenant= : Specific tenant ID (defaults to all)}';
    protected $description = 'Seed Chart of Accounts and Fee Config defaults for all tenants';

    public function handle(FeeConfigService $configService): int
    {
        $tenantId = $this->option('tenant');
        $tenants  = $tenantId
            ? Tenant::where('id', $tenantId)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return 1;
        }

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            $this->info("Tenant: {$tenant->id} ({$tenant->name})");

            // Chart of Accounts
            $existing = ChartOfAccount::systemAccounts()->count();
            if ($existing > 0) {
                $this->line("  ↳ Chart of Accounts: already seeded ({$existing} accounts)");
            } else {
                $seeder = new ChartOfAccountsSeeder();
                $seeder->setCommand($this);
                $seeder->run();
                $this->line("  ↳ Chart of Accounts: seeded " . ChartOfAccount::count() . " accounts ✓");
            }

            // Fee Config defaults
            $configService->seedDefaults();
            $this->line("  ↳ Fee Config: " . FeeConfig::count() . " keys ✓");

            tenancy()->end();
        }

        $this->newLine();
        $this->info('Done. Finance defaults seeded for ' . $tenants->count() . ' tenant(s).');
        return 0;
    }
}
