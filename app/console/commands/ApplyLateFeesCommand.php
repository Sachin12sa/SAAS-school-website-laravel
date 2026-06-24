<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Finance\LateFeeService;
use Illuminate\Console\Command;

/**
 * Apply opt-in late fees to overdue invoices, per school policy (SiteSettings).
 *
 * Idempotent — one late_fee line per invoice, recomputed each run. Schedule it
 * daily AFTER fees:update-overdue. Off unless a school enables late_fee_enabled.
 *
 *   php artisan fees:apply-late-fees
 *   php artisan fees:apply-late-fees --tenant=01J... --dry-run
 */
class ApplyLateFeesCommand extends Command
{
    protected $signature = 'fees:apply-late-fees
                            {--tenant= : Run for a specific tenant ID only}
                            {--dry-run : Show what would be charged without writing}';

    protected $description = 'Apply opt-in late fees to overdue invoices (idempotent, one late_fee line per invoice).';

    public function handle(LateFeeService $service): int
    {
        $tenants = Tenant::query()
            ->where('status', 'active')
            ->when($this->option('tenant'), fn ($q) => $q->where('id', $this->option('tenant')))
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No active tenants found.');
            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $grandTotal = 0.0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                $r = $service->applyForCurrentTenant($dryRun);

                if ($r['disabled'] ?? false) {
                    $this->line("  [{$tenant->id}] {$tenant->name}: late fees disabled — skipped.");
                } else {
                    $grandTotal += $r['total'];
                    $verb = $dryRun ? 'would apply' : 'applied';
                    $this->line("  [{$tenant->id}] {$tenant->name}: {$verb} {$r['applied']} late fee(s) totalling {$r['total']} ({$r['skipped']} unchanged).");
                }
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] ERROR — {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '') . "Late-fee run complete. Total: {$grandTotal}.");

        return self::SUCCESS;
    }
}
