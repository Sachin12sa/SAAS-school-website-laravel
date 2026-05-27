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

class ParentDashboardController extends Controller
{
    public function index()
    {
        $students = $this->children()->map(function ($student) {
            $student->attendance_percent = $this->attendancePercent((int) $student->id);

            // Per-child fee summary
            $fees = StudentFee::where('student_id', $student->id)->where('is_delete', 0)->get();
            $student->fee_paid = $fees->sum('paid_amount');
            $student->fee_due  = $fees->sum(fn ($f) => max(0, (float) $f->final_amount - (float) $f->paid_amount));

            return $student;
        });
        $notices = NoticeBoardModel::getRecordUser(Auth::user()->user_type);

        return view('tenant.sms.parent.dashboard', [
            'header_title'   => 'Parent Dashboard',
            'getStudents'    => $students,
            'TotalStudent'   => $students->count(),
            'TotalNotice'    => $notices->total(),
            'TotalFeeDue'    => $students->sum('fee_due'),
            'recentNotices'  => $notices->getCollection()->take(5),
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
        $weeks = WeekModel::getRecord()->map(function ($week) use ($student, $class, $subject) {
            $record = ClassSubjectTimetableModel::getRecordClassSubject($class, $student->section_id, $subject, $week->id);

            return [
                'week_name' => $week->name,
                'start_time' => $record?->start_time,
                'end_time' => $record?->end_time,
                'room_number' => $record?->room_number,
            ];
        })->all();

        return view('tenant.sms.parent.my_timetable', [
            'header_title' => 'Class Timetable',
            'getUser' => $student,
            'getClass' => ClassModel::find($class),
            'getSubject' => Subject::find($subject),
            'weeks' => $weeks,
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

        return view('tenant.sms.parent.my_attendance', [
            'header_title' => 'Attendance Report',
            'getStudent' => $student,
            'getRecord' => StudentAttendanceModel::getRecordStudent($student->id),
            'getClass' => StudentAttendanceModel::getMyClassStudent($student->id),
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
        $records = StudentFee::getStudentFees($student->id);

        return view('tenant.sms.parent.parent_student_fees', [
            'header_title' => 'Fee Details',
            'getStudent'   => $student,
            'getRecord'    => $records,
            'total_paid'   => $records->sum('paid_amount'),
            'total_due'    => $records->sum(fn ($f) => max(0, (float) $f->final_amount - (float) $f->paid_amount)),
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
