<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Services\Assessment\EntryException;
use App\Services\Assessment\EntryService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Marks entry from a phone.
 *
 * A Nepali school's teachers frequently have a phone and no laptop, and the
 * papers get marked at home. This is the same job the web grid does, sized for
 * a thumb.
 *
 * The controller is deliberately thin, and that is the whole design: every rule
 * already exists and is tested. Authorization is AssessmentPolicy — the same
 * per-subject gate the web screen uses, so a teacher reaches their own papers
 * and nobody else's. Writing is EntryService — so the maximum-marks guard, the
 * entry lock and the absent-is-not-zero invariant apply identically here, on
 * the web, in the CSV import and in anything built later.
 *
 * Nothing about marks is decided in this file. If it were, the phone and the
 * browser would eventually disagree about what a mark means, and a school would
 * have no way to tell which was right.
 */
class AssessmentTeacherApiController extends Controller
{
    use ApiResponse;

    public function __construct(private EntryService $entries) {}

    /**
     * GET /api/v1/assessments/teacher/papers
     *
     * Everything this teacher may enter marks against right now, across every
     * assessment still open. The phone's home screen for marking.
     */
    public function papers(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array((int) $user->user_type, [1, 2], true)) {
            return $this->error('Only staff can enter marks.', 403);
        }

        // Open for entry only. A verified or published assessment is not work
        // anybody can do, and listing it invites a teacher to tap into a screen
        // that will refuse them.
        $assessments = Assessment::current()
            ->whereIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Calculated->value])
            ->with(['subjects.subject:id,name', 'subjects.classRoom:id,name', 'subjects.components'])
            ->orderByDesc('id')
            ->get()
            ->reject(fn (Assessment $a) => $a->isLockedForEntry());

        $papers = collect();

        foreach ($assessments as $assessment) {
            foreach ($assessment->subjects as $subject) {
                if (! $user->can('enterMarksForSubject', $subject)) {
                    continue;
                }

                // Progress per paper, so a teacher can see at a glance which of
                // their eight subjects is the one still outstanding.
                $expected = $assessment->enrolledStudents(null, $subject->class_id)->count();
                $done = AssessmentEntry::where('assessment_subject_id', $subject->id)
                    ->where('status', '!=', EntryStatus::NotEntered->value)
                    ->distinct('student_id')
                    ->count('student_id');

                $papers->push([
                    'subject_id'      => $subject->id,
                    'assessment_id'   => $assessment->id,
                    'assessment_name' => $assessment->name,
                    'subject_name'    => $subject->subject->name ?? ('Subject #'.$subject->subject_id),
                    'class_name'      => $subject->classRoom->name ?? null,
                    'full_marks'      => (float) $subject->effectiveFullMarks(),
                    'students'        => $expected,
                    'entered'         => $done,
                ]);
            }
        }

        return $this->success(['papers' => $papers->values()]);
    }

    /**
     * GET /api/v1/assessments/teacher/roster?subject_id=
     *
     * One paper: its components, its students, and whatever is already entered.
     */
    public function roster(Request $request): JsonResponse
    {
        $request->validate(['subject_id' => ['required', 'integer']]);

        $subject = AssessmentSubject::with(['components', 'subject:id,name', 'assessment'])
            ->find($request->integer('subject_id'));

        if (! $subject) {
            return $this->error('That paper no longer exists.', 404);
        }

        // Read uses the "is this my paper?" gate rather than the writable one,
        // so a teacher can still see their own marks after entry closes.
        if (! $request->user()->can('isAssignedToSubject', $subject)) {
            return $this->error('That is not your paper.', 403);
        }

        $assessment = $subject->assessment;

        $students = $assessment->enrolledStudents(null, $subject->class_id);

        $existing = AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->keyBy(fn ($r) => (int) ($r->assessment_component_id ?? 0)));

        // The components ARE the columns, however many there are. A phone shows
        // one field per component exactly as the web grid does — a paper marked
        // Theory + Internal + Attendance is three fields, not two plus a
        // compromise.
        $components = $subject->components->isNotEmpty()
            ? $subject->components->sortBy('sort_order')->values()->map(fn ($c) => [
                'key'        => 'c'.$c->id,
                'name'       => $c->name,
                'full_marks' => (float) $c->full_marks,
                'pass_marks' => $c->pass_marks !== null ? (float) $c->pass_marks : null,
            ])
            : collect([[
                'key'        => 'value',
                'name'       => 'Marks',
                'full_marks' => (float) $subject->effectiveFullMarks(),
                'pass_marks' => $subject->pass_marks !== null ? (float) $subject->pass_marks : null,
            ]]);

        $roster = $students->map(function ($student) use ($subject, $existing) {
            $rows  = $existing[$student->id] ?? collect();
            $marks = [];

            if ($subject->components->isNotEmpty()) {
                foreach ($subject->components as $component) {
                    $entry = $rows[(int) $component->id] ?? null;
                    $marks['c'.$component->id] = $entry?->obtained !== null
                        ? (float) $entry->obtained
                        : null;
                }
            } else {
                $entry = $rows[0] ?? null;
                $marks['value'] = $entry?->obtained !== null ? (float) $entry->obtained : null;
            }

            return [
                'student_id'       => $student->id,
                'name'             => trim($student->name.' '.($student->last_name ?? '')),
                'roll_number'      => $student->roll_number,
                'admission_number' => $student->admission_number,
                // The row's status, not a per-component one: absence is a fact
                // about the student and the paper, not about a column.
                'status'           => optional($rows->first())->status?->value ?? EntryStatus::NotEntered->value,
                'marks'            => $marks,
            ];
        });

        return $this->success([
            'paper' => [
                'subject_id'      => $subject->id,
                'subject_name'    => $subject->subject->name ?? 'Subject',
                'assessment_name' => $assessment->name ?? '',
                'full_marks'      => (float) $subject->effectiveFullMarks(),
                'locked'          => $assessment?->isLockedForEntry() ?? true,
            ],
            'components' => $components->values(),
            'students'   => $roster->values(),
        ]);
    }

    /**
     * POST /api/v1/assessments/teacher/marks
     *
     * Save a batch. One bad mark does not discard the rest of the class.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'subject_id'          => ['required', 'integer'],
            'rows'                => ['required', 'array', 'min:1'],
            'rows.*.student_id'   => ['required', 'integer'],
            'rows.*.status'       => ['nullable', 'string'],
            'rows.*.marks'        => ['nullable', 'array'],
        ]);

        $subject = AssessmentSubject::with(['components', 'assessment'])
            ->find($request->integer('subject_id'));

        if (! $subject) {
            return $this->error('That paper no longer exists.', 404);
        }

        // The writable gate, re-checked on the write path. What the list
        // endpoint chose to show is not an access control.
        if (! $request->user()->can('enterMarksForSubject', $subject)) {
            return $this->error('You cannot enter marks for that paper.', 403);
        }

        $saved  = 0;
        $errors = [];

        foreach ($request->input('rows') as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            $marks     = $row['marks'] ?? [];

            $targets = $subject->components->isNotEmpty()
                ? $subject->components->mapWithKeys(fn ($c) => ['c'.$c->id => $c])->all()
                : ['value' => $subject];

            foreach ($targets as $key => $target) {
                [$status, $value] = $this->interpret(
                    $marks[$key] ?? null,
                    (string) ($row['status'] ?? '')
                );

                try {
                    $this->entries->record($target, $studentId, $value, $status, $request->user());

                    if ($status !== EntryStatus::NotEntered) {
                        $saved++;
                    }
                } catch (EntryException $e) {
                    $errors[] = ['student_id' => $studentId, 'message' => $e->getMessage()];
                }
            }
        }

        // Partial success is the honest answer: a mark above the maximum is one
        // teacher's typo, and refusing the other thirty-nine would be worse
        // than reporting the one.
        return $this->success(
            ['saved' => $saved, 'errors' => $errors],
            $errors === []
                ? "Saved {$saved} mark(s)."
                : "Saved {$saved} mark(s); ".count($errors).' could not be saved.'
        );
    }

    /**
     * What a submitted cell means. Identical to the web controller's rule, and
     * identical for the same reason.
     *
     * A typed number means a mark was entered. The status field records the
     * EXCEPTIONS — absent, exempt, withheld — and those carry no number, so
     * they still win over a value left in the box. Reading the status first
     * discarded every mark a teacher typed and reported success; it is worth
     * not repeating on a second surface.
     *
     * @return array{0:EntryStatus,1:?float}
     */
    private function interpret(mixed $value, string $statusRaw): array
    {
        $typed  = $value !== null && $value !== '';
        $status = $statusRaw !== '' ? EntryStatus::tryFrom($statusRaw) : null;

        if ($status && ! $status->expectsValue() && $status !== EntryStatus::NotEntered) {
            return [$status, null];
        }

        return $typed
            ? [EntryStatus::Entered, (float) $value]
            : [EntryStatus::NotEntered, null];
    }
}
