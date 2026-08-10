<?php

namespace App\Services\Assessment;

use App\Models\Assessment\ExamSeatAllocation;
use App\Models\Assessment\ExamSession;
use Illuminate\Support\Facades\DB;

/**
 * Seat allocation within a session's hall (V2 spec §16, SeatingService).
 *
 * Deterministic and re-runnable: seats are dealt in roll-number order, and
 * re-allocating wipes and re-deals — so a late admission changes the sheet
 * predictably instead of appending to the end.
 */
class SeatingService
{
    /**
     * @return array{allocated:int, capacity:?int}
     */
    public function allocate(ExamSession $session): array
    {
        $students = $session->assessment->enrolledStudents();
        $capacity = $session->hall?->no_of_seats;

        if ($capacity !== null && $capacity > 0 && $students->count() > $capacity) {
            throw new ScheduleConflictException([sprintf(
                'Hall %s seats %d but %d students are sitting this paper. Use a bigger hall or split the sitting.',
                $session->hall->hall_no ?? '?', $capacity, $students->count(),
            )]);
        }

        DB::transaction(function () use ($session, $students) {
            ExamSeatAllocation::where('exam_session_id', $session->id)->delete();

            $seat = 1;
            foreach ($students as $student) {
                ExamSeatAllocation::create([
                    'exam_session_id' => $session->id,
                    'student_id'      => $student->id,
                    'exam_hall_id'    => $session->exam_hall_id,
                    'seat_no'         => $seat++,
                ]);
            }
        });

        return ['allocated' => $students->count(), 'capacity' => $capacity];
    }
}
