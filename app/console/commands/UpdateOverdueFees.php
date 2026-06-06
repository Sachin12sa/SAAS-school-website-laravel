<?php

namespace App\Console\Commands;

use App\Models\StudentFee;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * UpdateOverdueFees
 *
 * Runs daily at midnight. Flips all student fees where:
 *   status = 'pending' AND due_date < today
 * to status = 'overdue'.
 *
 * This is a simple, safe state machine transition — pending → overdue.
 * Paid and partial fees are never touched.
 */
class UpdateOverdueFees extends Command
{
    protected $signature   = 'fees:update-overdue {--tenant= : Run for a specific tenant ID only}';
    protected $description = 'Mark all pending fees with a past due date as overdue';

    public function handle(): int
    {
        $today = now()->toDateString();

        // Get tenants to process
        $tenants = $this->option('tenant')
            ? Tenant::where('id', $this->option('tenant'))->get()
            : Tenant::all();

        $totalUpdated = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            $updated = StudentFee::where('status', 'pending')
                ->whereNotNull('due_date')
                ->where('due_date', '<', $today)
                ->where('is_delete', 0)
                ->update(['status' => 'overdue']);

            if ($updated > 0) {
                $this->line("  [{$tenant->id}] {$updated} fee(s) marked overdue.");
            }

            $totalUpdated += $updated;
            tenancy()->end();
        }

        $this->info("Done. {$totalUpdated} fee record(s) marked overdue across {$tenants->count()} tenant(s).");
        return self::SUCCESS;
    }
}
