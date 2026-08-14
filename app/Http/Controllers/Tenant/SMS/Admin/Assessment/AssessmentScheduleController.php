<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\ExamSession;
use App\Models\Assessment\ExamSessionAttendance;
use App\Models\ExamHall;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\ScheduleConflictException;
use App\Services\Assessment\ScheduleService;
use App\Services\Assessment\SeatingService;
use App\Services\Assessment\MarkSchemeService;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Exam sessions: the routine, seats, and exam-day attendance.
 *
 * Scheduling follows the setup rules (frozen once results are verified);
 * attendance follows the entry rules (a hall sheet is exam-day work). Every
 * refusal is a flash, never a 500 — a clashing timetable is an expected
 * outcome, and the coordinator gets every conflict in one message.
 */
class AssessmentScheduleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ScheduleService $scheduler,
        private SeatingService $seating,
        private EntryService $entries,
        private \App\Services\Assessment\AuditService $audit,
    ) {}

    /**
     * The routine, class first.
     *
     * V1 asked for exam → class → section and then showed that class's
     * subjects as a grid. V2 asked for an *assessment subject*, which meant the
     * screen was useless until subjects had been added by hand, and then
     * scheduled one subject per form submission. A school building a ten-paper
     * routine does not want ten round trips.
     *
     * So: choose a class, get one row per subject, fill the whole routine, save
     * once. Existing sessions pre-fill their rows.
     */
    public function index(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $scopes = $assessment->scopes()->with(['classRoom', 'programLevel.program'])->get();

        // Chosen by class id (the shared selector's vocabulary), falling back to
        // the scope id the old screen used so existing links keep working.
        $classId = $request->integer('class') ?: null;
        $scope   = $classId
            ? $scopes->firstWhere('class_id', $classId)
            : $scopes->firstWhere('id', $request->integer('scope') ?: $scopes->first()?->id);

        $sessions = ExamSession::with(['assessmentSubject.subject:id,name', 'hall', 'invigilator:id,name,last_name'])
            ->where('assessment_id', $assessment->id)
            ->orderBy('session_date')->orderBy('starts_at')
            ->get();

        // One row per subject OF THE CHOSEN CLASS, carrying any session it
        // already has. Subjects are pulled from what the class studies, not
        // retyped.
        //
        // Filtering by class is the whole point of picking one. Class 10 sits
        // Accountancy and Class 11 sits Physics; showing the union to both is
        // how an exam officer ends up scheduling a paper for a class that does
        // not take it.
        $bySubject = $sessions->keyBy('assessment_subject_id');

        $rows = $assessment->subjects()
            ->forScope($scope?->class_id, $scope?->program_level_id)
            ->with(['subject:id,name', 'components'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($subject) => [
                'subject' => $subject,
                'name'    => $subject->subject->name ?? ('Subject #'.$subject->subject_id),
                'session' => $bySubject[$subject->id] ?? null,
            ]);

        return view('tenant.sms.admin.assessment.schedule', [
            'header_title'  => 'Exam Routine — '.$assessment->name,
            'assessment'    => $assessment,
            'scopes'        => $scopes,
            'scope'         => $scope,
            // One list of what this exam covers, whichever kind each is —
            // the screen asks "which group?" and does not care that some are
            // school classes and some are programme levels.
            'classes'       => $scopes->map(fn ($sc) => (object) [
                                    'id'   => $sc->class_id ?: null,
                                    'name' => $sc->label(),
                                    'scope_id' => $sc->id,
                               ])->values(),
            'classId'       => $scope?->class_id,
            'sections'      => collect(),
            'sectionId'     => null,
            'rows'          => $rows,
            'sessions'      => $sessions,
            'halls'         => ExamHall::where('status', 1)->orderBy('hall_no')->get(),
            'invigilators'  => User::where('user_type', 2)->where('is_delete', 0)
                                 ->orderBy('name')->get(['id', 'name', 'last_name']),
            // Offered when the assessment has classes but no subjects yet.
            'available'     => app(SubjectSyncService::class)->available($assessment),
            // Active subjects this class does NOT study — the ones it makes
            // sense to offer adding. Excluding the ones already on the exam
            // keeps the list to things that would actually change something.
            'missingSubjects' => $scope
                ? \App\Models\Subject::where('is_delete', 0)->where('status', 0)
                    ->whereNotIn('id', $rows->pluck('subject.subject_id'))
                    ->orderBy('name')->get(['id', 'name', 'code'])
                : collect(),
            // The school's own mark schemes, for the picker.
            'schemes'       => app(MarkSchemeService::class)->library(),
            'canManage'     => $request->user()->can('update', $assessment),
            'canAttend'     => $request->user()->can('enterMarks', $assessment),
        ]);
    }

    /**
     * Save the whole routine in one request.
     *
     * A bad row must not discard the rest of the timetable, so each row is
     * attempted independently and every failure is reported together — the
     * same shape EntryService::saveMany() uses for marks.
     */
    public function storeRoutine(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $rows = $request->input('rows', []);
        $saved = 0;
        $errors = [];

        foreach ($rows as $subjectId => $row) {
            $subject = $assessment->subjects()->with('components')->find((int) $subjectId);
            if (! $subject) {
                continue;
            }

            // Marks first, and independently of the date: a school often sets
            // the mark scheme before the timetable is agreed, and skipping the
            // row would silently discard what they typed.
            $this->applyMarks($subject, $row);

            // A row with no date is simply not scheduled yet — not an error.
            if (($row['session_date'] ?? '') === '' || ($row['starts_at'] ?? '') === '' || ($row['ends_at'] ?? '') === '') {
                continue;
            }

            $name = $subject->subject->name ?? ('Subject #'.$subject->subject_id);

            // Rescheduling replaces the existing sitting rather than stacking a
            // second one on the same paper.
            $existing = ExamSession::where('assessment_id', $assessment->id)
                ->where('assessment_subject_id', $subject->id)
                ->first();

            try {
                if ($existing) {
                    $this->scheduler->reschedule($existing, [
                        'session_date'   => $row['session_date'],
                        'starts_at'      => $row['starts_at'],
                        'ends_at'        => $row['ends_at'],
                        'exam_hall_id'   => ($row['exam_hall_id'] ?? '') ?: null,
                        'invigilator_id' => ($row['invigilator_id'] ?? '') ?: null,
                    ], $request->user());
                } else {
                    $this->scheduler->schedule($assessment, [
                        'assessment_subject_id' => $subject->id,
                        'session_date'          => $row['session_date'],
                        'starts_at'             => $row['starts_at'],
                        'ends_at'               => $row['ends_at'],
                        'exam_hall_id'          => ($row['exam_hall_id'] ?? '') ?: null,
                        'invigilator_id'        => ($row['invigilator_id'] ?? '') ?: null,
                    ], $request->user());
                }
                $saved++;
            } catch (ScheduleConflictException $e) {
                $errors[] = $name.': '.implode(' ', $e->conflicts);
            }
        }

        if ($errors !== []) {
            return back()->with('error', sprintf(
                'Saved %d sitting(s). %d could not be scheduled — %s',
                $saved, count($errors), implode(' | ', array_slice($errors, 0, 3))
            ));
        }

        return back()->with('success', $saved > 0
            ? "Routine saved — {$saved} sitting(s)."
            : 'Nothing to save: fill a date and time for at least one subject.');
    }

    /**
     * Update a subject's mark scheme from its routine row.
     *
     * Blank means "leave it alone", not "set to zero" — an exam officer filling
     * in dates should not silently wipe the marks by tabbing past them. A
     * component appears when a full mark is given and is removed when that mark
     * is explicitly cleared to 0, which is how a school drops a practical.
     */
    private function applyMarks(\App\Models\Assessment\AssessmentSubject $subject, array $row): void
    {
        $touched = false;

        foreach ([
            ['theory',    'Theory',    'theory_full',    'theory_pass'],
            ['practical', 'Practical', 'practical_full', 'practical_pass'],
        ] as [$type, $label, $fullKey, $passKey]) {
            if (! array_key_exists($fullKey, $row)) {
                continue;
            }

            $full = $row[$fullKey];
            if ($full === null || $full === '') {
                continue;       // untouched
            }

            $full = (float) $full;
            $pass = ($row[$passKey] ?? '') === '' ? null : (float) $row[$passKey];

            $component = $subject->components->firstWhere('component_type', $type);

            if ($full <= 0) {
                // Explicitly zeroed: the school is saying this paper has no
                // practical (or no theory) at all.
                $component?->delete();
                $touched = true;
                continue;
            }

            if ($component) {
                $component->update(['full_marks' => $full, 'pass_marks' => $pass]);
            } else {
                \App\Models\Assessment\AssessmentComponent::create([
                    'assessment_subject_id' => $subject->id,
                    'name'                  => $label,
                    'component_type'        => $type,
                    'full_marks'            => $full,
                    'pass_marks'            => $pass,
                    'sort_order'            => $type === 'theory' ? 1 : 2,
                ]);
            }
            $touched = true;
        }

        if ($touched) {
            // The subject total follows its components, so a school never sees
            // a subject "out of 100" whose parts add to 75.
            $subject->load('components');
            $total = (float) $subject->components->sum('full_marks');
            $pass  = (float) $subject->components->sum('pass_marks');

            $subject->update([
                'full_marks' => $total > 0 ? $total : $subject->full_marks,
                'pass_marks' => $pass > 0 ? $pass : $subject->pass_marks,
            ]);
        }
    }

    /** Pull the scoped classes\' subjects onto the assessment. */
    public function syncSubjects(Request $request, Assessment $assessment, SubjectSyncService $sync)
    {
        $this->authorize('update', $assessment);

        $out = $sync->sync($assessment);

        if ($out['added'] === 0) {
            return back()->with('error',
                'No new subjects found. Check that the assessment has classes and that those classes have subjects assigned.');
        }

        $message = sprintf('Added %d subject(s) from the class.', $out['added']);
        if ($out['skipped'] > 0) {
            $message .= sprintf(' %d were already on the assessment.', $out['skipped']);
        }
        if ($out['conflicts'] !== []) {
            $message .= ' '.implode(' ', $out['conflicts']);
        }

        return back()->with($out['conflicts'] === [] ? 'success' : 'error', $message);
    }

    /**
     * Take the subject list from the classes again, from scratch.
     *
     * For an exam whose papers were built before subjects were keyed by class,
     * or whose class subject lists have since been corrected. Anything with
     * marks entered survives untouched.
     */
    public function rebuildSubjects(Request $request, Assessment $assessment, SubjectSyncService $sync)
    {
        $this->authorize('update', $assessment);

        $out = $sync->rebuild($assessment);

        $message = sprintf(
            'Rebuilt from the classes: %d subject(s) added, %d replaced.',
            $out['added'], $out['removed']
        );

        if ($out['kept'] !== []) {
            $message .= ' '.implode(' ', $out['kept']);
        }

        if ($out['added'] === 0) {
            return back()->with('error', $message.
                ' Nothing was found — check that these classes have subjects assigned, and that those assignments are Active.');
        }

        return back()->with('success', $message);
    }

    /**
     * Add a subject to a CLASS from the routine screen, then pull it onto the
     * exam.
     *
     * The escape hatch for the real case: an exam officer building a routine
     * notices the class is missing a paper. Sending them to Academics → Class
     * Subjects and back is three screens for one row.
     *
     * It writes to `class_subjects`, not to the exam. That is the difference
     * that matters: the subject genuinely becomes one this class studies, so
     * the timetable, the next exam and this one all agree. Adding it to the
     * exam alone would leave the school's own records saying otherwise.
     */
    public function addClassSubject(Request $request, Assessment $assessment, SubjectSyncService $sync)
    {
        $this->authorize('update', $assessment);

        $data = $request->validate([
            'class_id'   => ['required', 'integer', \Illuminate\Validation\Rule::exists('classes', 'id')
                                ->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'subject_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('subjects', 'id')
                                ->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'section_id' => ['nullable', 'integer'],
        ]);

        // Only a class this exam actually covers — otherwise the routine screen
        // becomes a way to edit any class in the school.
        abort_unless(
            $assessment->scopes()->where('class_id', $data['class_id'])->exists(),
            403,
            'That class is not on this assessment.'
        );

        $sectionId = $data['section_id'] ?? \App\Models\ClassSubjectModel::where('class_id', $data['class_id'])
            ->where('is_delete', 0)
            ->whereNotNull('section_id')
            ->value('section_id');

        \App\Models\ClassSubjectModel::updateOrCreate(
            [
                'class_id'   => $data['class_id'],
                'section_id' => $sectionId,
                'subject_id' => $data['subject_id'],
            ],
            // status 0 is ACTIVE on this table.
            ['status' => 0, 'is_delete' => 0, 'created_by' => $request->user()->id],
        );

        $out = $sync->sync($assessment->fresh('scopes'));

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            after: ['class_subject_added' => $data['subject_id'], 'class' => $data['class_id']],
            reason: 'Subject added to the class from the routine screen',
        );

        return back()->with('success', $out['added'] > 0
            ? 'Subject added to the class and put on this exam.'
            : 'Subject added to the class. It was already on this exam.');
    }

    /**
     * Apply one of the school's mark schemes to a class's papers.
     *
     * The routine offered exactly two boxes, theory and practical, so an exam
     * marked out of Theory + Internal + Attendance could not be described at
     * all. A school's schemes are already written down; this applies them.
     */
    public function applyScheme(Request $request, Assessment $assessment, MarkSchemeService $schemes)
    {
        $this->authorize('update', $assessment);

        $data = $request->validate([
            'parts'   => ['required', 'array', 'min:1'],
            'parts.*' => ['integer'],
            'class'   => ['nullable', 'integer'],
            'level'   => ['nullable', 'integer'],
        ], [], ['parts' => 'mark scheme']);

        $out = $schemes->applyToClass(
            $assessment,
            $data['class'] ?? null,
            $data['level'] ?? null,
            $data['parts'],
        );

        if ($out['applied'] === 0) {
            return back()->with('error',
                'Nothing changed — every subject here already has marks entered, so its scheme is fixed.');
        }

        $message = sprintf('Mark scheme applied to %d subject(s).', $out['applied']);

        if ($out['skipped'] !== []) {
            $message .= ' Left alone because marks are already entered: '.implode(', ', $out['skipped']).'.';
        }

        return back()->with('success', $message);
    }

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $data = $request->validate([
            'assessment_subject_id' => ['required', 'integer'],
            'session_date'          => ['required', 'date'],
            'starts_at'             => ['required', 'date_format:H:i'],
            'ends_at'               => ['required', 'date_format:H:i'],
            'exam_hall_id'          => ['nullable', 'integer'],
            'invigilator_id'        => ['nullable', 'integer'],
            'notes'                 => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless(
            $assessment->subjects()->whereKey($data['assessment_subject_id'])->exists(),
            404
        );

        try {
            $this->scheduler->schedule($assessment, $data, $request->user());
        } catch (ScheduleConflictException $e) {
            return back()->withInput()->with('error', implode(' ', $e->conflicts));
        }

        return back()->with('success', 'Session scheduled.');
    }

    public function destroy(Request $request, Assessment $assessment, ExamSession $session)
    {
        $this->authorize('update', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        $session->seats()->delete();
        $session->attendances()->delete();
        $session->delete();

        return back()->with('success', 'Session removed.');
    }

    /**
     * Tell the families: routine published. Uses the same notification channel
     * as V1 (in-app + push through SchoolNotificationService), aimed at the
     * assessment's own cohort. Post parent-merge, guardians read the student
     * account, so notifying the students reaches the family.
     */
    public function notify(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $students = $assessment->enrolledStudents();
        if ($students->isEmpty()) {
            return back()->with('error', 'No students in this assessment\'s classes.');
        }

        $count = ExamSession::where('assessment_id', $assessment->id)->count();
        if ($count === 0) {
            return back()->with('error', 'Schedule at least one session before notifying.');
        }

        app(\App\Services\Notifications\SchoolNotificationService::class)->alert(
            recipients: \App\Models\User::whereIn('id', $students->pluck('id'))->get(),
            category:   'exam',
            title:      '🗓️ Exam routine published: '.$assessment->name,
            body:       $count.' session(s) scheduled — check your exam timetable.',
            url:        url('/sms/student/my_exam_timetable'),
            icon:       'bi-calendar-check',
            tone:       'info',
        );

        return back()->with('success', 'Routine sent to '.$students->count().' student(s) and their families.');
    }

    // ── Seating ──────────────────────────────────────────────────────────────

    public function allocateSeats(Request $request, Assessment $assessment, ExamSession $session)
    {
        $this->authorize('update', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        try {
            $out = $this->seating->allocate($session);
        } catch (ScheduleConflictException $e) {
            return back()->with('error', implode(' ', $e->conflicts));
        }

        return redirect()
            ->route('admin.assessment.schedule.seats', [$assessment->id, $session->id])
            ->with('success', "Allocated {$out['allocated']} seat(s).");
    }

    public function seats(Assessment $assessment, ExamSession $session)
    {
        $this->authorize('view', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        return view('tenant.sms.admin.assessment.session_seats', [
            'header_title' => 'Seat Plan',
            'assessment'   => $assessment,
            'session'      => $session->load(['assessmentSubject.subject:id,name', 'hall']),
            'seats'        => $session->seats()->with('student:id,name,last_name,roll_number,admission_number')->get(),
        ]);
    }

    // ── Exam-day attendance ─────────────────────────────────────────────────

    public function attendance(Assessment $assessment, ExamSession $session)
    {
        $this->authorize('view', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        $marked = $session->attendances()->get()->keyBy('student_id');

        return view('tenant.sms.admin.assessment.session_attendance', [
            'header_title' => 'Exam Attendance',
            'assessment'   => $assessment,
            'session'      => $session->load(['assessmentSubject.subject:id,name', 'hall']),
            'students'     => $assessment->enrolledStudents(),
            'marked'       => $marked,
            'canAttend'    => request()->user()->can('enterMarks', $assessment),
        ]);
    }

    public function storeAttendance(Request $request, Assessment $assessment, ExamSession $session)
    {
        $this->authorize('enterMarks', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        $data = $request->validate([
            'absent'   => ['nullable', 'array'],
            'absent.*' => ['integer'],
        ]);

        $absentIds = collect($data['absent'] ?? [])->map(fn ($id) => (int) $id);

        foreach ($assessment->enrolledStudents() as $student) {
            ExamSessionAttendance::updateOrCreate(
                ['exam_session_id' => $session->id, 'student_id' => $student->id],
                [
                    'status'    => $absentIds->contains($student->id)
                        ? ExamSessionAttendance::ABSENT
                        : ExamSessionAttendance::PRESENT,
                    'marked_by' => $request->user()->id,
                    'marked_at' => now(),
                ]
            );
        }

        return back()->with('success', 'Attendance saved — '.$absentIds->count().' absent.');
    }

    /**
     * Push this session's absences into the marks grid: every absent student
     * gets absent entries for this subject through EntryService, so the
     * absent-is-not-zero invariant holds without anyone re-typing.
     */
    public function applyAttendance(Request $request, Assessment $assessment, ExamSession $session)
    {
        $this->authorize('enterMarks', $assessment);
        abort_unless((int) $session->assessment_id === (int) $assessment->id, 404);

        $subject = $session->assessmentSubject()->with('components')->firstOrFail();
        $targets = $subject->components->isEmpty() ? [$subject] : $subject->components->all();

        $absent = $session->attendances()
            ->where('status', ExamSessionAttendance::ABSENT)
            ->pluck('student_id');

        $applied = 0;
        foreach ($absent as $studentId) {
            foreach ($targets as $target) {
                $this->entries->markAbsent($target, (int) $studentId, $request->user());
                $applied++;
            }
        }

        return back()->with('success',
            $absent->isEmpty()
                ? 'No absences to apply.'
                : "Recorded {$absent->count()} absent student(s) in the marks grid."
        );
    }
}
