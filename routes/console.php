<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billing:generate-recurring')->dailyAt('00:10');

// ── Auto-generate monthly invoices on the 1st of every month at 6:00 AM ──────
// Creates draft invoices for all active students (monthly + yearly fees).
// Invoices are DRAFT — accountant reviews and publishes before collecting.
Schedule::command('finance:generate-monthly-invoices')
    ->monthlyOn(1, '06:00')
    ->appendOutputTo(storage_path('logs/monthly-invoices.log'));

// Mark pending fees as overdue when their due date has passed.
// Runs just after midnight so the list is accurate every morning.
Schedule::command('fees:update-overdue')->dailyAt('00:15');

// Flag hostel gate passes where student hasn't returned by expected time.
Schedule::call(function () {
    foreach (App\Models\Tenant::all() as $tenant) {
        tenancy()->initialize($tenant);
        App\Models\HostelGatePass::where('status', 'Outside')
            ->where('expected_return_at', '<', now())
            ->update(['status' => 'Overdue']);
        tenancy()->end();
    }
})->dailyAt('06:00')->name('hostel.flag-overdue-gate-passes');

// Send fee reminders to students/parents for overdue or soon-due fees.
// Window configured per-school via SiteSetting: fee_due_reminder_days (default: 3).
Schedule::command('fees:send-reminders')->dailyAt('09:00');

// Evaluate Smart Trigger rules and draft AI messages for admin review in the AI Inbox.
// Runs at 07:00 so drafts are ready when admins open the portal each morning.
Schedule::command('triggers:evaluate')->dailyAt('07:00');

// Send AI morning briefings to school admins / principals.
// Runs every 5 minutes so per-tenant timezone delivery windows (configurable per school)
// are checked frequently — each school gets exactly one briefing per configured slot per day.
Schedule::command('copilot:briefing')->everyFiveMinutes();
