<?php

namespace App\Http\Controllers\Tenant\SMS\Parent;

use App\Http\Controllers\Controller;
use App\Models\BusAllotment;
use App\Models\ClassModel;
use App\Models\ClassSubjectModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\ExamScheduleModel;
use App\Models\HostelAllotment;
use App\Models\MarksRegisterModel;
use App\Models\NoticeBoardModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\StudentHealthRecord;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeekModel;
use App\Services\GradingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ParentDashboardController extends Controller
{
    public function index()
    {
        $students    = $this->children();
        $studentIds  = $students->pluck('id')->all();

        // Audit P3 + P6 FIX: was running N separate ->get() queries (one per child).
        // Now: ONE aggregate query for fees, ONE for attendance — no matter how many children.

        // Fee summary — single DB query, group by student_id
        $feeSummaries = DB::table('student_fees')
            ->whereIn('student_id', $studentIds)
            ->where('is_delete', 0)
            ->selectRaw('student_id,
                SUM(paid_amount)   AS fee_paid,
                SUM(GREATEST(0, COALESCE(final_amount, amount) - paid_amount)) AS fee_due')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        // Attendance summary — single query, group by student_id
        $attendanceSummaries = DB::table('student_attendances')
            ->whereIn('student_id', $studentIds)
            ->selectRaw('student_id,
                SUM(attendance_type = 1) AS present,
                COUNT(*) AS total')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $students = $students->map(function ($student) use ($feeSummaries, $attendanceSummaries) {
            $att = $attendanceSummaries[$student->id] ?? null;
            $fee = $feeSummaries[$student->id]        ?? null;

            $student->attendance_percent = ($att && $att->total > 0)
                ? (int) round(($att->present / $att->total) * 100)
                : 0;
            $student->fee_paid = (float) ($fee?->fee_paid ?? 0);
            $student->fee_due  = (float) ($fee?->fee_due  ?? 0);

            return $student;
        });

        $notices = NoticeBoardModel::getRecordUser(Auth::user()->user_type);

        return view('tenant.sms.parent.dashboard', [
            'header_title'  => 'Parent Dashboard',
            'getStudents'   => $students,
            'TotalStudent'  => $students->count(),
            'TotalNotice'   => $notices->total(),
            'TotalFeeDue'   => $students->sum('fee_due'),
            'recentNotices' => $notices->getCollection()->take(5),
        ]);
    }

    public function childrenList()
    {
        return view('tenant.sms.parent.my_student', [
            'header_title' => 'My Children',
            'getRecord' => $this->children(),
        ]);
    }

    public function notices()
    {
        return view('tenant.sms.parent.my_notice_board', [
            'header_title' => 'Notice Board',
            'getRecord' => NoticeBoardModel::getRecordUser(Auth::user()->user_type),
        ]);
    }

    public function subjects(User $student)
    {
        $student = $this->authorizeChild($student);

        return view('tenant.sms.parent.my_student_subject', [
            'header_title' => 'Subjects',
            'getUser' => $student,
            'getRecord' => ClassSubjectModel::mySubject($student->class_id, $student->section_id),
        ]);
    }

    public function subjectTimetable(User $student, int $class, int $subject)
    {
        $student = $this->authorizeChild($student);

        // Audit P1 FIX: validate that $class belongs to the child and $subject is taught in that class.
        // Without this, a parent could craft a URL with any class_id/subject_id and probe
        // timetable data for classes unrelated to their child.
        abort_unless(
            (int) $student->class_id === $class,
            403,
            'Class does not match the student record.'
        );

        $subjectBelongsToClass = \Illuminate\Support\Facades\DB::table('class_subjects')
            ->where('class_id', $class)
            ->where('subject_id', $subject)
            ->where('tenant_id', tenant('id'))
            ->exists();

        abort_unless($subjectBelongsToClass, 403, 'Subject is not assigned to this class.');

        $weeks = WeekModel::getRecord()->map(function ($week) use ($student, $class, $subject) {
            $record = ClassSubjectTimetableModel::getRecordClassSubject($class, $student->section_id, $subject, $week->id);

            return [
                'week_name'   => $week->name,
                'start_time'  => $record?->start_time,
                'end_time'    => $record?->end_time,
                'room_number' => $record?->room_number,
            ];
        })->all();

        return view('tenant.sms.parent.my_timetable', [
            'header_title' => 'Class Timetable',
            'getUser'      => $student,
            'getClass'     => ClassModel::find($class),
            'getSubject'   => Subject::find($subject),
            'weeks'        => $weeks,
        ]);
    }

    public function examTimetable(User $student)
    {
        $student = $this->authorizeChild($student);

        return view('tenant.sms.parent.my_exam_timetable', [
            'header_title' => 'Exam Timetable',
            'getStudent' => $student,
            'getRecord' => $this->examTimetableData($student),
        ]);
    }

    public function examResult(User $student)
    {
        $student = $this->authorizeChild($student);
        $result = [];
        $grader = app(GradingService::class);

        foreach (MarksRegisterModel::getExam($student->id) as $exam) {
            $subjects = [];
            $totalFullMarks = 0;
            $totalObtainedMarks = 0;
            $isFailed = false;

            foreach (MarksRegisterModel::getExamSubject($exam->exam_id, $student->id) as $mark) {
                $grade = $grader->gradeSubject(
                    (float) ($mark->theory_obtained ?? $mark->exam ?? 0),
                    (float) ($mark->practical_obtained ?? $mark->test_work ?? 0),
                    (float) ($mark->theory_full_marks ?? 75),
                    (float) ($mark->practical_full_marks ?? 25),
                    (float) ((($mark->theory_credit_hour ?? 0) + ($mark->practical_credit_hour ?? 0)) ?: ($mark->credit_hour ?? 4)),
                    (bool) ($mark->is_absent ?? false),
                    (float) ($mark->theory_pass_marks ?? (($mark->theory_full_marks ?? 75) * .35)),
                    (float) ($mark->practical_pass_marks ?? (($mark->practical_full_marks ?? 25) * .40))
                );
                $subjectTotal = $grade['total'];
                $fullMark = (int) ($mark->full_mark ?? 0);
                $passingMark = (int) ($mark->passing_mark ?? 0);

                $subjects[] = [
                    'subject_name' => $mark->subject_name,
                    'class_work' => $mark->class_work,
                    'home_work' => $mark->home_work,
                    'test_work' => $mark->test_work,
                    'exam' => $mark->exam,
                    'total_score' => $subjectTotal,
                    'full_mark' => $fullMark,
                    'passing_mark' => $passingMark,
                    'letter_grade' => $grade['letter_grade'],
                    'grade_point' => $grade['grade_point'],
                ];

                $isFailed = $isFailed || ! $grade['passed'];
                $totalFullMarks += $fullMark;
                $totalObtainedMarks += $subjectTotal;
            }

            $result[] = [
                'exam_name' => $exam->exam_name,
                'subject' => $subjects,
                'total_full_marks' => $totalFullMarks,
                'total_obtained_marks' => $totalObtainedMarks,
                'percentage' => $totalFullMarks > 0 ? ($totalObtainedMarks / $totalFullMarks) * 100 : 0,
                'final_result' => $isFailed ? 'Fail' : 'Pass',
            ];
        }

        return view('tenant.sms.parent.my_exam_result', [
            'header_title' => 'Exam Result',
            'getStudent' => $student,
            'getRecord' => $result,
        ]);
    }

    public function attendance(User $student)
    {
        $student = $this->authorizeChild($student);

        // Audit P4 FIX: pass filters so view filter controls actually work
        $filters = request()->only(['attendance_date', 'attendance_type']);

        // Attendance summary using DB aggregates (not loading all records)
        $summary = DB::table('student_attendances')
            ->where('student_id', $student->id)
            ->selectRaw('
                SUM(attendance_type = 1) AS present,
                SUM(attendance_type = 2) AS absent,
                SUM(attendance_type = 3) AS late,
                SUM(attendance_type = 4) AS half_day,
                COUNT(*) AS total')
            ->first();

        $attendancePercent = ($summary->total > 0)
            ? (int) round(($summary->present / $summary->total) * 100)
            : 0;

        // Monthly breakdown — last 6 months
        $monthlySummary = DB::table('student_attendances')
            ->where('student_id', $student->id)
            ->where('attendance_date', '>=', now()->subMonths(6)->startOfMonth()->toDateString())
            ->selectRaw("DATE_FORMAT(attendance_date, '%Y-%m') as ym,
                SUM(attendance_type = 1) AS present,
                SUM(attendance_type = 2) AS absent,
                COUNT(*) AS total")
            ->groupBy('ym')
            ->orderByDesc('ym')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'label'   => \Carbon\Carbon::createFromFormat('Y-m', $r->ym)->format('M Y'),
                'present' => (int) $r->present,
                'absent'  => (int) $r->absent,
                'total'   => (int) $r->total,
                'pct'     => $r->total > 0 ? round($r->present / $r->total * 100) : 0,
            ])->values();

        return view('tenant.sms.parent.my_attendance', [
            'header_title'      => 'Attendance Report',
            'getStudent'        => $student,
            'getRecord'         => StudentAttendanceModel::getRecordStudent($student->id, $filters),
            'getClass'          => StudentAttendanceModel::getMyClassStudent($student->id),
            'summary'           => $summary,
            'attendancePercent' => $attendancePercent,
            'monthlySummary'    => $monthlySummary,
        ]);
    }

    public function calendar(User $student)
    {
        $student = $this->authorizeChild($student);
        $subjects = ClassSubjectModel::mySubject($student->class_id, $student->section_id);
        $weeks = WeekModel::getRecord();

        $timetable = $subjects->map(function ($subject) use ($student, $weeks) {
            $slots = $weeks->map(function ($week) use ($student, $subject) {
                $record = ClassSubjectTimetableModel::getRecordClassSubject($subject->class_id, $student->section_id, $subject->subject_id, $week->id);

                if (!$record || !$record->start_time) {
                    return null;
                }

                return [
                    'start_time' => $record->start_time,
                    'end_time' => $record->end_time,
                    'fullcalender_day' => $week->fullcalender_day,
                ];
            })->filter()->values()->all();

            return [
                'subject_name' => $subject->subject_name,
                'week' => $slots,
            ];
        })->filter(fn ($item) => count($item['week']) > 0)->values()->all();

        return view('tenant.sms.parent.my_calender', [
            'header_title' => 'Calendar',
            'getStudent' => $student,
            'getTimetable' => $timetable,
            'getExamTimetable' => $this->examTimetableData($student),
        ]);
    }

    public function fees(User $student)
    {
        $student = $this->authorizeChild($student);

        // Audit P5 + P10 FIX: load with payment history so parent can see receipts
        $records = StudentFee::with(['feeType', 'payments' => fn ($q) => $q->orderByDesc('payment_date')])
            ->where('student_id', $student->id)
            ->where('is_delete', 0)
            ->orderByRaw('CASE WHEN status = "paid" THEN 1 ELSE 0 END')
            ->orderByDesc('due_date')
            ->get();

        $totalPaid = (float) $records->sum('paid_amount');
        $totalDue  = (float) $records->sum(fn ($f) => max(0, (float) $f->final_amount - (float) $f->paid_amount));

        $summary = [
            'total'    => (float) $records->sum('final_amount'),
            'paid'     => $totalPaid,
            'due'      => $totalDue,
            'overdue'  => $records->where('status', 'overdue')->count(),
            'pending'  => $records->whereIn('status', ['pending', 'partial'])->count(),
            'paid_count' => $records->where('status', 'paid')->count(),
        ];

        return view('tenant.sms.parent.parent_student_fees', [
            'header_title' => 'Fee Details',
            'getStudent'   => $student,
            'getRecord'    => $records,
            'total_paid'   => $totalPaid,
            'total_due'    => $totalDue,
            'summary'      => $summary,
        ]);
    }

    public function transport(User $student)
    {
        $student  = $this->authorizeChild($student);
        $allotment = BusAllotment::where('student_id', $student->id)
            ->where('status', 1)
            ->with(['bus', 'route', 'stop'])
            ->latest()
            ->first();

        return view('tenant.sms.parent.my_student_transport', [
            'header_title' => 'Transport',
            'getStudent'   => $student,
            'allotment'    => $allotment,
        ]);
    }

    public function hostel(User $student)
    {
        $student  = $this->authorizeChild($student);
        $allotment = HostelAllotment::where('student_id', $student->id)
            ->where('status', 'Active')
            ->with(['hostel', 'room'])
            ->latest()
            ->first();

        return view('tenant.sms.parent.my_student_hostel', [
            'header_title' => 'Hostel',
            'getStudent'   => $student,
            'allotment'    => $allotment,
        ]);
    }

    // ── Homework (Fix P8) ─────────────────────────────────────────────────────

    public function homework(User $student)
    {
        $student = $this->authorizeChild($student);

        $homework = \App\Models\HomeworkModel::with(['subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->where('class_id', $student->class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id))
            ->where('is_delete', 0)
            ->where(fn ($q) => $q->where('task_type', 'homework')->orWhereNull('task_type'))
            ->orderByDesc('submission_date')
            ->get();

        $submittedIds = $homework->filter(fn ($hw) => $hw->submissions->isNotEmpty())->pluck('id')->all();

        return view('tenant.sms.parent.homework.list', [
            'header_title'  => 'Homework',
            'getStudent'    => $student,
            'getRecord'     => $homework,
            'submittedIds'  => $submittedIds,
        ]);
    }

    public function health(User $student)
    {
        $student = $this->authorizeChild($student);
        $records = StudentHealthRecord::where('student_id', $student->id)
            ->latest('examined_date')
            ->get();

        return view('tenant.sms.parent.my_student_health', [
            'header_title' => 'Health Records',
            'getStudent'   => $student,
            'records'      => $records,
            'latest'       => $records->first(),
        ]);
    }

    private function children()
    {
        return User::getMyStudent(Auth::id());
    }

    private function authorizeChild(User $student): User
    {
        abort_unless(
            $student->user_type == 3 && $student->parents()->where('users.id', Auth::id())->exists(),
            403,
            'You do not have access to this student.'
        );

        return $student;
    }

    private function attendancePercent(int $studentId): int
    {
        $counts = StudentAttendanceModel::where('student_id', $studentId)
            ->selectRaw('attendance_type, count(*) as total')
            ->groupBy('attendance_type')
            ->pluck('total', 'attendance_type');

        $present = (int) ($counts[1] ?? 0);
        $total = $present + (int) ($counts[2] ?? 0) + (int) ($counts[3] ?? 0) + (int) ($counts[4] ?? 0);

        return $total > 0 ? (int) round(($present / $total) * 100) : 0;
    }

    private function examTimetableData(User $student): array
    {
        $result = [];

        foreach (ExamScheduleModel::getExam($student->class_id) as $exam) {
            $subjects = [];

            foreach (ExamScheduleModel::getExamTimetable($exam->exam_id, $student->class_id) as $schedule) {
                $subjects[] = [
                    'subject_name' => $schedule->subject_name,
                    'exam_date' => $schedule->exam_date,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room_number' => $schedule->room_number,
                    'full_mark' => $schedule->full_mark,
                    'passing_mark' => $schedule->passing_mark,
                ];
            }

            $result[] = [
                'name' => $exam->exam_name,
                'exam' => $subjects,
            ];
        }

        return $result;
    }
}
