<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\ClassModel;
use Illuminate\Support\Collection;

/**
 * Admit cards for V2 assessments (audit gap G11).
 *
 * The last thing V1 could do that V2 could not, and not a small one: a school
 * in Nepal cannot run an exam without admit cards. A student is not let into
 * the hall without one.
 *
 * The V1 builder and its print view are reused unchanged. `admit_card_templates`
 * already models the card a school designed — style, accent colour, cards per
 * page, which of photo/roll/symbol/section/room/schedule to show — and those
 * designs must survive the engine change.
 *
 * What changes is the source of the routine. V1 read `exam_schedules`; this
 * reads V2 `exam_sessions`, and shapes each row to the same contract the print
 * view already expects (`exam_date`, `start_time`, `room_number`, `subject->name`)
 * so not one line of the view had to move.
 *
 * One rule worth stating: an admit card is only as honest as the routine behind
 * it. A card printed for an assessment with no scheduled sittings would tell a
 * student to turn up on no particular day, so that case is refused rather than
 * printed empty.
 */
class AdmitCardService
{
    public function __construct(private FamilyResultService $family) {}

    /**
     * @return array{
     *   exam: Assessment, class: ?ClassModel, students: Collection,
     *   schedule: Collection, sessions: int
     * }
     */
    public function build(Assessment $assessment, ?int $classId = null, ?int $sectionId = null): array
    {
        $scope = $this->resolveScope($assessment, $classId);

        $students = $assessment->enrolledStudents($sectionId)
            ->when($scope !== null, fn (Collection $c) => $c->where('class_id', (int) $scope->class_id))
            ->values();

        return [
            'exam'     => $assessment,
            'class'    => $scope ? ClassModel::find($scope->class_id) : null,
            'students' => $students,
            'schedule' => $this->schedule($assessment, $sectionId),
            'sessions' => $assessment->sessions()->count(),
        ];
    }

    /**
     * The routine, shaped exactly as V1's print view reads it.
     *
     * Deliberately reuses the V1 column names — `exam_date`, `start_time`,
     * `room_number` — because renaming them would mean rewriting a working
     * print view for no gain to any school.
     *
     * @return Collection<int,object>
     */
    private function schedule(Assessment $assessment, ?int $sectionId = null): Collection
    {
        return $assessment->sessions()
            ->with(['assessmentSubject.subject:id,name', 'hall'])
            ->orderBy('session_date')
            ->orderBy('starts_at')
            ->get()
            ->map(fn ($session) => (object) [
                'exam_date'   => $session->session_date?->toDateString(),
                'start_time'  => $session->starts_at,
                'end_time'    => $session->ends_at,
                'room_number' => $session->hall->hall_no ?? null,
                'subject'     => (object) [
                    'name' => $session->assessmentSubject->subject->name
                        ?? ('Subject #'.($session->assessmentSubject->subject_id ?? '?')),
                ],
            ]);
    }

    /**
     * Which class the cards are for.
     *
     * An assessment usually covers one class; where it covers several the caller
     * picks, because a single admit card cannot honestly name two classes.
     */
    private function resolveScope(Assessment $assessment, ?int $classId): ?AssessmentScope
    {
        $scopes = $assessment->scopes;

        if ($classId !== null) {
            return $scopes->firstWhere('class_id', $classId);
        }

        return $scopes->count() === 1 ? $scopes->first() : null;
    }
}
