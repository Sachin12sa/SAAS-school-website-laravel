<?php

namespace App\Listeners;

use App\Events\StudentMarkedAbsent;
use App\Notifications\StudentAbsentNotification;
use App\Services\Attendance\AttendancePolicy;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentOnAbsence implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(StudentMarkedAbsent $event): void
    {
        // School Settings → Attendance → "Auto-notify parents on absence".
        // Off by default, so a school only sends absence alerts once it opts in.
        if (! app(AttendancePolicy::class)->notifyParentsOnAbsence()) {
            return;
        }

        $student = $event->student;

        // Parent → Student merge: the family signs in with the Student ID, so we
        // notify the student account directly. FCM reaches the family's device
        // (the student's fcm_token), the database channel surfaces it in the
        // in-app bell, and mail falls back to the guardian email
        // (see User::routeNotificationForMail). Each channel skips silently when
        // its target is missing, so a student with no email / no device simply
        // gets fewer channels — never an error.
        $student->notify(new StudentAbsentNotification(
            $student,
            $event->attendanceDate,
            $event->remarks,
        ));
    }
}
