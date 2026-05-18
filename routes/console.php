<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billing:generate-recurring')->dailyAt('00:10');

// Send fee reminders to students/parents for overdue or soon-due fees.
// Window configured per-school via SiteSetting: fee_due_reminder_days (default: 3).
Schedule::command('fees:send-reminders')->dailyAt('09:00');
