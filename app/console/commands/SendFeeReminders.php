<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Models\StudentFee;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\FeeReminderNotification;
use Illuminate\Console\Command;

/**
 * Iterates every active tenant and sends fee reminders to students and their parents.
 *
 * A fee is included when:
 *   - status != 'paid'
 *   - due_date <= today  (overdue) OR due_date is within the school's reminder window
 *   - is_delete = 0
 *
 * The reminder window is configured per-school via:
 *   SiteSetting: fee_due_reminder_days (default: 3)
 *
 * Schedule: daily at 09:00 — see routes/console.php
 * Run manually: php artisan fees:send-reminders [--tenant=<id>] [--dry-run]
 */
class SendFeeReminders extends Command
{
    protected $signature = 'fees:send-reminders
                            {--tenant= : Run only for a specific tenant ID}
                            {--dry-run : List what would be sent without actually sending}';

    protected $description = 'Send fee payment reminders to students and parents for all active tenants.';

    public function handle(): int
    {
        $isDryRun   = $this->option('dry-run');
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

        $totalNotified = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                $notified = $this->processForTenant($tenant, $isDryRun);
                $totalNotified += $notified;
                $this->line("  [{$tenant->id}] {$tenant->name}: {$notified} reminder(s) queued.");
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] {$tenant->name}: ERROR — {$e->getMessage()}");
            } finally {
                tenancy()->end();
            }
        }

        $action = $isDryRun ? 'would be sent' : 'queued';
        $this->info("Fee reminders complete. {$totalNotified} reminder(s) {$action} across {$tenants->count()} tenant(s).");

        return self::SUCCESS;
    }

    /**
     * Process one tenant: find students with unpaid/overdue fees and notify them + parents.
     */
    private function processForTenant(Tenant $tenant, bool $isDryRun): int
    {
        // Reminder window: how many days ahead to warn (0 = overdue only)
        $reminderDays = (int) SiteSetting::get('fee_due_reminder_days', 3);
        $schoolName   = SiteSetting::get('school_name', $tenant->name);

        $cutoffDate = now()->addDays($reminderDays)->toDateString();

        // Find all students who have at least one unpaid fee due by the cutoff
        $studentIds = StudentFee::where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->where('due_date', '<=', $cutoffDate)
            ->whereNotNull('due_date')
            ->pluck('student_id')
            ->unique()
            ->values();

        if ($studentIds->isEmpty()) {
            return 0;
        }

        $notified = 0;

        foreach ($studentIds as $studentId) {
            $student = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->find($studentId);

            if (! $student) {
                continue;
            }

            // Calculate their totals
            $fees = StudentFee::where('student_id', $studentId)
                ->where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->where('due_date', '<=', $cutoffDate)
                ->whereNotNull('due_date')
                ->get();

            $totalDue     = $fees->sum(fn ($f) => max(0, (float) $f->final_amount - (float) ($f->paid_amount ?? 0)));
            $overdueCount = $fees->where('due_date', '<=', now()->toDateString())->count();

            if ($totalDue <= 0) {
                continue;
            }

            $notification = new FeeReminderNotification($student, $totalDue, $overdueCount, $schoolName);

            if (! $isDryRun) {
                // Notify the student directly
                if (! empty($student->email)) {
                    $student->notify($notification);
                }

                // Notify all linked parents
                $parents = $student->parents()->where('is_delete', 0)->get();
                foreach ($parents as $parent) {
                    if (! empty($parent->email) || ! empty($parent->fcm_token)) {
                        $parent->notify(new FeeReminderNotification($student, $totalDue, $overdueCount, $schoolName));
                    }
                }
            } else {
                $this->line(sprintf(
                    '    [DRY] Student #%d %s — NPR %s (%d overdue)',
                    $student->id,
                    trim($student->name . ' ' . ($student->last_name ?? '')),
                    number_format($totalDue, 2),
                    $overdueCount,
                ));
            }

            $notified++;
        }

        return $notified;
    }
}
