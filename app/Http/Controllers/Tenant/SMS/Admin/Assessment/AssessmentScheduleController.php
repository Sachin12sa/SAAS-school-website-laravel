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
    ) {}

    public function index(Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $sessions = ExamSession::with(['assessmentSubject.subject:id,name', 'hall', 'invigilator:id,name,last_name'])
            ->where('assessment_id', $assessment->id)
            ->orderBy('session_date')->orderBy('starts_at')
            ->get();

        $scheduledSubjectIds = $sessions->pluck('assessment_subject_id');

        return view('tenant.sms.admin.assessment.schedule', [
            'header_title' => 'Schedule — '.$assessment->name,
            'assessment'   => $assessment,
            'sessions'     => $sessions,
            'unscheduled'  => $assessment->subjects()->with('subject:id,name')->get()
                                ->reject(fn ($s) => $scheduledSubjectIds->contains($s->id)),
            'halls'        => ExamHall::where('status', 1)->orderBy('hall_no')->get(),
            'invigilators' => User::where('user_type', 2)->where('is_delete', 0)
                                ->orderBy('name')->get(['id', 'name', 'last_name']),
            'canManage'    => request()->user()->can('update', $assessment),
            'canAttend'    => request()->user()->can('enterMarks', $assessment),
        ]);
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
