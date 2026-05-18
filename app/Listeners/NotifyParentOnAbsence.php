<?php

namespace App\Listeners;

use App\Events\StudentMarkedAbsent;
use App\Notifications\StudentAbsentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentOnAbsence implements ShouldQueue
{
    public function handle(StudentMarkedAbsent $event): void
    {
        $student = $event->student;

        // Load parents linked via student_parent pivot
        $parents = $student->parents()->where('is_delete', 0)->get();

        foreach ($parents as $parent) {
            if (! empty($parent->email)) {
                $parent->notify(new StudentAbsentNotification(
                    $student,
                    $event->attendanceDate,
                    $event->remarks,
                ));
            }
        }
    }
}
