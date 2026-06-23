<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AI\Proactive\ChronicAbsenceRule;
use App\Services\AI\Proactive\OverdueFeesNoticeRule;
use App\Services\AI\Proactive\ProactiveAgent;
use App\Services\AI\Proactive\ProactiveRule;
use Illuminate\Console\Command;

/**
 * Phase 4 proactive autonomy: scan each active school and file AI action drafts
 * for admin approval. Drafts surface in /admin/ai/action-drafts — nothing is
 * applied until an admin approves.
 *
 * Schedule: daily — see routes/console.php
 * Manual:  php artisan ai:proactive-scan [--tenant=<id>] [--dry-run]
 */
class ProactiveScanCommand extends Command
{
    protected $signature = 'ai:proactive-scan
                            {--tenant= : Run only for a specific tenant ID}
                            {--dry-run : Show what would be proposed without filing drafts}';

    protected $description = 'Proactively scan each active school and propose AI actions for admin approval.';

    public function handle(ProactiveAgent $agent): int
    {
        $tenants = Tenant::query()
            ->where('status', 'active')
            ->when($this->option('tenant'), fn ($q) => $q->where('id', $this->option('tenant')))
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No active tenants found.');
            return self::SUCCESS;
        }

        $total = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                if ($this->option('dry-run')) {
                    foreach ($this->rules() as $rule) {
                        $proposal = $rule->evaluate();
                        $this->line($proposal
                            ? "  [{$tenant->id}] would propose: {$proposal['summary']}"
                            : "  [{$tenant->id}] {$rule->key()}: nothing to propose");
                    }
                } else {
                    $filed  = $agent->scan($this->rules());
                    $total += $filed;
                    $this->line("  [{$tenant->id}] {$tenant->name}: {$filed} action(s) proposed.");
                }
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] ERROR — {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $this->info("Proactive scan complete. {$total} action(s) proposed.");

        return self::SUCCESS;
    }

    /** @return ProactiveRule[] */
    private function rules(): array
    {
        return [
            new OverdueFeesNoticeRule(),
            new ChronicAbsenceRule(),
        ];
    }
}
