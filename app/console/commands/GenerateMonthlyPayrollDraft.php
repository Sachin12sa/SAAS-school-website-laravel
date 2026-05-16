<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\PayrollService;
use Illuminate\Console\Command;

class GenerateMonthlyPayrollDraft extends Command
{
    protected $signature   = 'payroll:generate-draft
                              {--period= : Payroll period in YYYY-MM format (defaults to current month)}
                              {--tenant= : Specific tenant ID to process (defaults to all active tenants)}';

    protected $description = 'Generate draft payslips for all active staff across all tenants (runs on the 25th)';

    public function handle(PayrollService $service): void
    {
        $period = $this->option('period') ?? now()->format('Y-m');

        $this->info("Generating payroll drafts for period: {$period}");

        $tenantQuery = Tenant::query();
        if ($this->option('tenant')) {
            $tenantQuery->where('id', $this->option('tenant'));
        }

        $tenants = $tenantQuery->get();
        $this->info("Processing {$tenants->count()} tenant(s)...");

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                if (! $service->isAttendanceLocked($period)) {
                    $this->warn("  [{$tenant->id}] Skipped — attendance not locked for {$period}.");
                    continue;
                }

                // Auto-create festival bonus drafts in Ashwin (9) or Kartik (10)
                $month = (int) substr($period, -2);
                if (in_array($month, [9, 10])) {
                    $bonusCount = $service->createFestivalBonus($period);
                    if ($bonusCount > 0) {
                        $this->info("  [{$tenant->id}] Created {$bonusCount} festival bonus draft(s).");
                    }
                }

                $service->generateMonthlyPayroll($period);
                $this->info("  [{$tenant->id}] Payroll jobs dispatched.");
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] Failed: {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $this->info('Done.');
    }
}
