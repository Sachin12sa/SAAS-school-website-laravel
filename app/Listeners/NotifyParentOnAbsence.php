<?php

namespace App\Listeners;

use App\Events\StudentMarkedAbsent;
use App\Notifications\StudentAbsentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentOnAbsence implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(StudentMarkedAbsent $event): void
    {
        $student = $event->student;

        // Load parents linked via student_parent pivot
        $parents = $student->parents()->where('is_delete', 0)->get();

        foreach ($parents as $parent) {
            // Notify if the parent has ANY contact channel:
            // email (web/mail channel) OR fcm_token (mobile push).
            // Previously this was email-only, which silently dropped notifications
            // for mobile-only parents who never set an email address.
            if (! empty($parent->email) || ! empty($parent->fcm_token)) {
                $parent->notify(new StudentAbsentNotification(
                    $student,
                    $event->attendanceDate,
                    $event->remarks,
                ));
            }
        }
    }
}
