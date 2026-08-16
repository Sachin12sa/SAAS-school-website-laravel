<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Models\SmartTrigger;
use App\Models\Tenant;
use App\Services\SmartTrigger\SmartTriggerService;
use Illuminate\Console\Command;

/**
 * Evaluates all active Smart Trigger rules across all active tenants.
 *
 * For each tenant, iterates active triggers and calls SmartTriggerService
 * which creates SmartTriggerDraft records for any conditions that fire.
 * Admins then review and send from the AI Inbox.
 *
 * Schedule: daily at 07:00 — see routes/console.php
 * Run manually: php artisan triggers:evaluate [--tenant=<id>] [--dry-run]
 */
class EvaluateSmartTriggers extends Command
{
    protected $signature = 'triggers:evaluate
                            {--tenant= : Run only for a specific tenant ID}
                            {--dry-run : Show what would fire without creating drafts}';

    protected $description = 'Evaluate Smart Trigger rules for all active tenants and create draft messages.';

    public function handle(SmartTriggerService $service): int
    {
        $isDryRun     = $this->option('dry-run');
        $tenantFilter = $this->option('tenant');

        $tenants = Tenant::query()
            ->where('status', 'active')
            ->where('payment_status', 'paid')
            ->when($tenantFilter, fn ($q) => $q->where('id', $tenantFilter))
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No active tenants found.');
            return self::SUCCESS;
        }

        $totalDrafts = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                // Skip schools that have not given AI consent
                if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
                    tenancy()->end();
                    continue;
                }

                $triggers = SmartTrigger::active()->get();

                if ($triggers->isEmpty()) {
                    tenancy()->end();
                    continue;
                }

                $draftCount = 0;

                foreach ($triggers as $trigger) {
                    if ($isDryRun) {
                        $this->line("  [DRY] [{$tenant->id}] Would evaluate trigger #{$trigger->id}: {$trigger->name}");
                        continue;
                    }

                    $created     = $service->evaluateTrigger($trigger);
                    $draftCount += $created;

                    if ($created > 0) {
                        $this->line("  [{$tenant->id}] Trigger \"{$trigger->name}\": {$created} draft(s) created.");
                    }
                }

                $totalDrafts += $draftCount;

                if ($draftCount > 0) {
                    $this->info("  [{$tenant->id}] {$tenant->name}: {$draftCount} total draft(s) queued in AI Inbox.");
                }
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] {$tenant->name}: ERROR — {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $action = $isDryRun ? '(dry run)' : 'created';
        $this->info("Smart Triggers evaluation complete. {$totalDrafts} draft(s) {$action} across {$tenants->count()} tenant(s).");

        return self::SUCCESS;
    }
}
