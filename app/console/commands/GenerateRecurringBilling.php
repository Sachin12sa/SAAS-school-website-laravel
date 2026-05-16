<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\RecurringBillingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateRecurringBilling extends Command
{
    protected $signature = 'billing:generate-recurring {--date= : Run date in Y-m-d format}';

    protected $description = 'Generate due recurring student fees for every active tenant.';

    public function handle(RecurringBillingService $billing): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today();
        $total = 0;

        Tenant::query()->where('status', 'active')->get()->each(function (Tenant $tenant) use ($billing, $date, &$total) {
            tenancy()->initialize($tenant);
            $created = $billing->generateDue($date);
            $total += $created;
            $this->line($tenant->id.' '.$tenant->name.': '.$created.' recurring fee(s)');
            tenancy()->end();
        });

        $this->info('Recurring billing complete. '.$total.' fee(s) generated.');

        return self::SUCCESS;
    }
}
