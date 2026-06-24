<?php

namespace App\Http\Controllers\Tenant\SMS\Student;

use App\Http\Controllers\Controller;
use App\Models\BookIssue;
use App\Models\BusAllotment;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\ExamScheduleModel;
use App\Models\HomeworkModel;
use App\Models\HostelAllotment;
use App\Models\MarksRegisterModel;
use App\Models\NoticeBoardModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentCategory;
use App\Models\StudentFee;
use App\Models\StudentHealthRecord;
use App\Models\WeekModel;
use App\Services\GradingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $student = Auth::user();

        // Higher-Ed students have no class_id — resolve their programme enrolment so
        // the portal shows Programme / Batch / Semester / Section instead of class.
        [$isHE, $heEnrollment, $heCurrentLevel] = $this->resolveHigherEd($student);

        $attendanceCounts = StudentAttendanceModel::where('student_id', $student->id)
            ->selectRaw('attendance_type, count(*) as total')
            ->groupBy('attendance_type')
            ->pluck('total', 'attendance_type');

        $present = (int) ($attendanceCounts[1] ?? 0);
        $absent = (int) ($attendanceCounts[2] ?? 0);
        $late = (int) ($attendanceCounts[3] ?? 0);
        $halfDay = (int) ($attendanceCounts[4] ?? 0);
        $totalAttendance = $present + $absent + $late + $halfDay;

        $subjects = $this->subjectsForStudent();
        $pendingHomework = HomeworkModel::getRecordStudent($student->class_id, $student->id);
        $upcomingExams = ExamScheduleModel::getExamTimetableDashboard($student->class_id);
        $recentNotices = NoticeBoardModel::getRecordUser($student->user_type);

        // Section and category names for the welcome card
        $sectionName  = $student->section_id
            ? optional(ClassSectionModel::find($student->section_id))->name
            : null;
        $categoryName = $student->category_id
            ? optional(StudentCategory::find($student->category_id))->name
            : null;

        return view('tenant.sms.student.dashboard', [
            'header_title'    => 'Student Dashboard',
            'TotalSubject'    => $subjects->count(),
            'TotalHomework'   => $pendingHomework->total(),
            'TotalExam'       => $upcomingExams->count(),
            'AttendancePercent' => $totalAttendance > 0 ? round(($present / $totalAttendance) * 100) : 0,
            'PresentCount'    => $present,
            'AbsentCount'     => $absent,
            'LateCount'       => $late,
            'HalfDayCount'    => $halfDay,
            'getRecentHomework' => $pendingHomework->getCollection()->take(5),
            'getUpcomingExams'  => $upcomingExams,
            'getRecentNotice'   => $recentNotices->getCollection()->take(5),
            'getSubjects'       => $subjects,
            'sectionName'       => $sectionName,
            'categoryName'      => $categoryName,
            'isHE'              => $isHE,
            'heEnrollment'      => $heEnrollment,
            'heCurrentLevel'    => $heCurrentLevel,
        ]);
    }

    /**
     * Resolve a student's Higher-Ed enrolment (programme / batch / level / section).
     * Returns [isHE, enrollment|null, currentLevel|null]. K-12 students → [false, null, null].
     */
    private function resolveHigherEd($student): array
    {
        if ($student->class_id || ! \Illuminate\Support\Facades\Schema::hasTable('program_enrollments')) {
            return [false, null, null];
        }

        $enrollment = \App\Models\HigherEd\ProgramEnrollment::with(['program', 'batch', 'heSection', 'levelEnrollments.level'])
            ->where('student_id', $student->id)
            ->orderByRaw("FIELD(status, 'active') DESC")
            ->orderByDesc('id')
            ->first();

        if (! $enrollment) {
            return [false, null, null];
        }

        $currentLevel = $enrollment->levelEnrollments->sortByDesc('id')->firstWhere('status', 'enrolled')
            ?? $enrollment->levelEnrollments->sortByDesc('id')->first();

        return [true, $enrollment, $currentLevel];
    }

    public function subjects()
    {
        return view('tenant.sms.student.my_subject', [
            'header_title' => 'My Subjects',
            'getRecord' => $this->subjectsForStudent(),
        ]);
    }

    public function timetable()
    {
        $student = Auth::user();
        $weeks = WeekModel::getRecord();
        $subjects = $this->subjectsForStudent();
        $today = strtolower(now()->format('l'));

        $records = $weeks->map(function ($week) use ($subjects, $student, $today) {
            $slots = $subjects->map(function ($subject) use ($week, $student) {
                $record = ClassSubjectTimetableModel::where([
                    'class_id' => $subject->class_id,
                    'section_id' => $student->section_id,
                    'subject_id' => $subject->subject_id,
                    'week_id' => $week->id,
                ])->first();

                if (!$record || !$record->start_time) {
                    return null;
                }

                return [
                    'subject_name' => $subject->subject_name,
                    'start_time' => $record->start_time,
                    'end_time' => $record->end_time,
                    'room_number' => $record->room_number,
                ];
            })->filter()->sortBy('start_time')->values()->all();

            return [
                'week_name' => $week->name,
                'is_today' => strtolower($week->name) === $today,
                'slots' => $slots,
            ];
        })->all();

        return view('tenant.sms.student.my_timetable', [
            'header_title' => 'My Timetable',
            'getRecord' => $records,
        ]);
    }

    public function examTimetable()
    {
        return view('tenant.sms.student.my_exam_timetable', [
            'header_title' => 'My Exam Timetable',
            'getRecord' => $this->examTimetableData(),
        ]);
    }

    public function examResult()
    {
        $result = [];
        $grader = app(GradingService::class);

        foreach (MarksRegisterModel::getExam(Auth::id()) as $exam) {
            $subjects = [];
            $totalFullMarks = 0;
            $totalObtainedMarks = 0;
            $isFailed = false;

            foreach (MarksRegisterModel::getExamSubject($exam->exam_id, $exam->student_id) as $mark) {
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

        return view('tenant.sms.student.my_exam_result', [
            'header_title' => 'My Exam Result',
            'getRecord' => $result,
        ]);
    }

    public function attendance()
    {
        $studentId = Auth::id();
        $filters   = request()->only(['class_id', 'attendance_date', 'attendance_type']);

        // Audit S9 FIX: was ->get() loading ALL attendance history into memory.
        // For a 5-year student this could be 1000+ rows. Use DB aggregates instead.
        $summary = StudentAttendanceModel::where('student_id', $studentId)
            ->selectRaw('attendance_type, COUNT(*) as cnt')
            ->groupBy('attendance_type')
            ->pluck('cnt', 'attendance_type');

        $present  = (int) ($summary[1] ?? 0);
        $absent   = (int) ($summary[2] ?? 0);
        $late     = (int) ($summary[3] ?? 0);
        $halfDay  = (int) ($summary[4] ?? 0);
        $total    = $present + $absent + $late + $halfDay;

        // Monthly breakdown — last 6 months via DB GROUP BY (not PHP collection)
        $monthlySummary = \Illuminate\Support\Facades\DB::table('student_attendances')
            ->where('student_id', $studentId)
            ->where('attendance_date', '>=', now()->subMonths(6)->startOfMonth()->toDateString())
            ->selectRaw("DATE_FORMAT(attendance_date, '%Y-%m') as ym,
                SUM(attendance_type = 1) as present,
                SUM(attendance_type = 2) as absent,
                SUM(attendance_type = 3) as late,
                SUM(attendance_type = 4) as half_day,
                COUNT(*) as total")
            ->groupBy('ym')
            ->orderByDesc('ym')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'label'    => \Carbon\Carbon::createFromFormat('Y-m', $r->ym)->format('M Y'),
                'present'  => (int) $r->present,
                'absent'   => (int) $r->absent,
                'late'     => (int) $r->late,
                'half_day' => (int) $r->half_day,
                'total'    => (int) $r->total,
            ])
            ->values();

        return view('tenant.sms.student.my_attendance', [
            'header_title'      => 'My Attendance',
            'getRecord'         => StudentAttendanceModel::getRecordStudent($studentId, $filters),
            'getClass'          => StudentAttendanceModel::getMyClassStudent($studentId),
            'monthlySummary'    => $monthlySummary,
            'overallPresent'    => $present,
            'overallAbsent'     => $absent,
            'overallLate'       => $late,
            'overallHalfDay'    => $halfDay,
            'overallTotal'      => $total,
            'attendancePercent' => $total > 0 ? round(($present / $total) * 100) : 0,
        ]);
    }

    public function notices()
    {
        return view('tenant.sms.student.my_notice_board', [
            'header_title' => 'My Notice Board',
            'getRecord' => NoticeBoardModel::getRecordUser(Auth::user()->user_type),
        ]);
    }

    public function books()
    {
        return view('tenant.sms.student.my_book', [
            'header_title' => 'My Books',
            'getRecord' => BookIssue::getMemberBooks(Auth::id()),
        ]);
    }

    public function libraryFines()
    {
        $records = BookIssue::getMemberFines(Auth::id());

        $totalUnpaid = $records->where('fine_status', 'unpaid')->sum('fine_amount');
        $totalAccruing = $records
            ->where('status', 'overdue')
            ->where('fine_per_day', '>', 0)
            ->sum(fn ($issue) => Carbon::parse($issue->due_date)->startOfDay()->diffInDays(now()->startOfDay()) * (int) $issue->fine_per_day);

        return view('tenant.sms.student.my_library_fine', [
            'header_title' => 'My Library Fines',
            'getRecord' => $records,
            'totalUnpaid' => $totalUnpaid,
            'totalAccruing' => $totalAccruing,
        ]);
    }

    public function fees()
    {
        // Fix S13: load fee records WITH payment history for receipt view
        $records = StudentFee::with(['feeType', 'payments' => fn ($q) => $q->orderByDesc('payment_date')])
            ->where('student_id', Auth::id())
            ->where('is_delete', 0)
            ->orderByRaw('CASE WHEN status = "paid" THEN 1 ELSE 0 END')
            ->orderByDesc('due_date')
            ->get();

        $summary = [
            'total'    => (float) $records->sum('final_amount'),
            'paid'     => (float) $records->sum('paid_amount'),
            'due'      => (float) $records->sum(fn ($fee) => max(0, (float) $fee->final_amount - (float) $fee->paid_amount)),
            'overdue'  => $records->whereIn('status', ['overdue'])->count(),
            'pending'  => $records->whereIn('status', ['pending', 'partial'])->count(),
        ];

        return view('tenant.sms.student.student_my_fees', [
            'header_title' => 'My Fees',
            'getRecord'    => $records,
            'total_paid'   => $summary['paid'],
            'total_due'    => $summary['due'],
            'summary'      => $summary,
        ]);
    }

    public function calendar()
    {
        $student = Auth::user();
        $subjects = $this->subjectsForStudent();
        $weeks = WeekModel::getRecord();

        $timetable = $subjects->map(function ($subject) use ($student, $weeks) {
            $slots = $weeks->map(function ($week) use ($student, $subject) {
                $record = ClassSubjectTimetableModel::where([
                    'class_id' => $subject->class_id,
                    'section_id' => $student->section_id,
                    'subject_id' => $subject->subject_id,
                    'week_id' => $week->id,
                ])->first();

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

        return view('tenant.sms.student.my_calender', [
            'header_title' => 'My Calendar',
            'getTimetable' => $timetable,
            'getExamTimetable' => $this->examTimetableData(),
        ]);
    }

    public function transport()
    {
        $allotment = BusAllotment::where('student_id', Auth::id())
            ->where('status', 1)
            ->with(['bus', 'route', 'stop'])
            ->latest()
            ->first();

        return view('tenant.sms.student.my_transport', [
            'header_title' => 'My Transport',
            'allotment'    => $allotment,
        ]);
    }

    public function hostel()
    {
        $allotment = HostelAllotment::where('student_id', Auth::id())
            ->where('status', 'Active')
            ->with(['hostel', 'room'])
            ->latest()
            ->first();

        return view('tenant.sms.student.my_hostel', [
            'header_title' => 'My Hostel',
            'allotment'    => $allotment,
        ]);
    }

    public function health()
    {
        $records = StudentHealthRecord::where('student_id', Auth::id())
            ->latest('examined_date')
            ->get();

        return view('tenant.sms.student.my_health', [
            'header_title' => 'My Health Records',
            'records'      => $records,
            'latest'       => $records->first(),
        ]);
    }

    private function subjectsForStudent()
    {
        $student = Auth::user();

        if (!$student?->class_id) {
            return collect();
        }

        return ClassSubjectModel::mySubject($student->class_id, $student->section_id);
    }

    private function examTimetableData(): array
    {
        $classId = Auth::user()->class_id;
        $result = [];

        // Higher-Ed students have no class_id → no class-based exam timetable.
        if (! $classId) {
            return $result;
        }

        foreach (ExamScheduleModel::getExam($classId) as $exam) {
            $subjects = [];

            foreach (ExamScheduleModel::getExamTimetable($exam->exam_id, $classId) as $schedule) {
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
