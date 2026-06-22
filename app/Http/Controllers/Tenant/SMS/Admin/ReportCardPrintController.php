<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\MarksRegisterModel;
use App\Models\MarksheetTemplate;
use App\Models\SiteSetting;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use App\Services\GradingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * ReportCardPrintController
 *
 * THE MISSING PRINT PIPELINE for the Report Card Builder.
 *
 * Flow:
 *   1. GET  /admin/report-card/print  → selector form (template + exam + class)
 *   2. POST /admin/report-card/print  → generates per-student HTML with marks table
 *   3. Browser window.print() saves as PDF
 *
 * Variable substitution covers all tokens defined in ExaminationController::marksheetVariables()
 * The marks table is injected into the template's {marks_table} placeholder.
 */
class ReportCardPrintController extends Controller
{
    public function __construct(private GradingService $grader) {}

    // ── Selector Form ─────────────────────────────────────────────────────────
    public function selectForm(Request $request)
    {
        return view('tenant.sms.admin.report_card.print_select', [
            'templates'  => MarksheetTemplate::orderBy('name')->get(),
            'exams'      => ExamModel::where('is_delete', 0)->orderByDesc('id')->get(['id', 'name', 'grading_system']),
            'classes'    => ClassModel::getClass(),
            'sections'   => ClassSectionModel::where('is_delete', 0)->get()->groupBy('class_id'),
            'sessions'   => AcademicSessionModel::getAll(),
        ]);
    }

    // ── Generate Report Cards ─────────────────────────────────────────────────
    public function generate(Request $request)
    {
        $request->validate([
            'template_id'   => 'required|integer|exists:marksheet_templates,id',
            'exam_id'       => 'required|integer|exists:exams,id',
            'class_id'      => 'required|integer|exists:classes,id',
            'section_id'    => 'nullable|integer|exists:class_sections,id',
            'student_ids'   => 'nullable|array',
            'student_ids.*' => 'integer|exists:users,id',
        ]);

        $template = MarksheetTemplate::findOrFail($request->template_id);
        $exam     = ExamModel::findOrFail($request->exam_id);
        $students = $this->loadStudents((int) $request->class_id, $request->section_id, $request->student_ids);

        if ($students->isEmpty()) {
            return back()->with('error', 'No students found for the selected class/section.');
        }

        return $this->renderReportCards($template, $exam, $students, (int) $request->class_id, $request->section_id);
    }

    // ── One-click single-student report card (from the Marks Register row) ─────
    public function printStudent(Request $request)
    {
        $request->validate([
            'exam_id'     => 'required|integer|exists:exams,id',
            'student_id'  => 'required|integer|exists:users,id',
            'template_id' => 'nullable|integer|exists:marksheet_templates,id',
        ]);

        $exam     = ExamModel::findOrFail($request->exam_id);
        $template = $request->filled('template_id')
            ? MarksheetTemplate::findOrFail($request->template_id)
            : MarksheetTemplate::orderByDesc('status')->orderBy('id')->first();

        if (! $template) {
            return redirect()->route('admin.report-card.templates')
                ->with('error', 'Create a report card template first, then print.');
        }

        $students = $this->loadStudents(null, null, [(int) $request->student_id]);
        if ($students->isEmpty()) {
            return back()->with('error', 'Student not found.');
        }

        $student = $students->first();
        return $this->renderReportCards($template, $exam, $students, (int) $student->class_id, $student->section_id);
    }

    // ── Shared pipeline ───────────────────────────────────────────────────────

    /** Students for a class/section and/or an explicit id list. */
    private function loadStudents(?int $classId, $sectionId, ?array $studentIds)
    {
        return User::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->where('users.user_type', 3)
            ->where('users.is_delete', 0)
            ->when($classId, fn ($q) => $q->where('users.class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('users.section_id', $sectionId))
            ->when(! empty($studentIds), fn ($q) => $q->whereIn('users.id', $studentIds))
            ->orderBy('users.roll_number')->orderBy('users.name')
            ->get();
    }

    /** Build + render report cards for a set of students (shared by bulk & single). */
    private function renderReportCards(MarksheetTemplate $template, ExamModel $exam, $students, int $classId, $sectionId)
    {
        // Grade exactly like the Marks Register / Grade Sheet: exam's scale + scheme.
        $this->grader->forScale($exam->grade_scale_id);
        $scheme = $exam->markScheme();

        // All marks for this exam at once (prevents N+1)
        $allMarks = MarksRegisterModel::where('exam_id', $exam->id)
            ->with('examSchedule.subject')->get()->groupBy('student_id');

        $subjects = ExamScheduleModel::getSubject($exam->id, $classId, $sectionId);

        $positions = \DB::table('exam_positions')
            ->where('tenant_id', tenant('id'))
            ->where('exam_id', $exam->id)
            ->where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->pluck('class_rank', 'student_id');

        $schoolInfo = [
            'institute_name'      => SiteSetting::get('institute_name', tenant('name') ?? 'School'),
            'institute_address'   => SiteSetting::get('institute_address', ''),
            'institute_email'     => SiteSetting::get('institute_email', ''),
            'institute_mobile_no' => SiteSetting::get('institute_phone', ''),
        ];

        $printDate   = now()->format('d F Y');
        $sessionName = AcademicSessionModel::getCurrent()?->name ?? '';
        // school_logo may be a relative path OR a /storage/... URL — handle both.
        $rawLogo = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
        $logoUrl = '';
        if ($rawLogo) {
            $logoUrl = str_starts_with($rawLogo, '/') || str_starts_with($rawLogo, 'http')
                ? url($rawLogo)
                : url(Storage::url($rawLogo));
        }

        // Signature images (uploaded on the template) — resolved once.
        $sigImg = fn ($path) => $path
            ? '<img src="' . url(Storage::url($path)) . '" alt="" style="max-height:46px;max-width:150px;object-fit:contain;">'
            : '';
        $signatures = [
            'left'   => $sigImg($template->left_signature),
            'middle' => $sigImg($template->middle_signature),
            'right'  => $sigImg($template->right_signature),
        ];

        $reportCards = [];
        foreach ($students as $student) {
            $marks       = $allMarks->get($student->id, collect());
            $marksResult = $this->buildMarksData($marks, $subjects, $scheme, $exam->grading_system ?? null);
            $attendance  = $this->attendancePercent($student->id);
            $position    = $positions->get($student->id);

            $headerHtml  = $this->substituteVariables(
                $template->header_content ?? '',
                $student, $exam, $sessionName, $printDate,
                $marksResult, $schoolInfo, $logoUrl, $position, $signatures, $attendance
            );
            $footerHtml  = $this->substituteVariables(
                $template->footer_content ?? '',
                $student, $exam, $sessionName, $printDate,
                $marksResult, $schoolInfo, $logoUrl, $position, $signatures, $attendance
            );

            $reportCards[] = compact('student', 'headerHtml', 'footerHtml', 'marksResult', 'marks');
        }

        return view('tenant.sms.admin.report_card.print', compact(
            'template', 'exam', 'subjects', 'reportCards',
            'schoolInfo', 'printDate', 'sessionName'
        ));
    }

    /** Best-effort attendance % for a student (— when no records exist). */
    private function attendancePercent(int $studentId): string
    {
        try {
            $summary = StudentAttendanceModel::getSummary($studentId);
            $total   = array_sum($summary);
            if ($total <= 0) {
                return '—';
            }
            // Everything that isn't absence/leave counts as present.
            $present = $total;
            foreach ($summary as $label => $count) {
                $l = strtolower((string) $label);
                if (str_contains($l, 'absent') || str_contains($l, 'leave')) {
                    $present -= (int) $count;
                }
            }
            return round(max($present, 0) / $total * 100) . '%';
        } catch (\Throwable) {
            return '—';
        }
    }

    // ── Variable Substitution ─────────────────────────────────────────────────

    private function substituteVariables(
        string $html,
        User   $student,
        ExamModel $exam,
        string $session,
        string $printDate,
        array  $marksResult,
        array  $school,
        string $logoUrl,
        mixed  $position,
        array  $signatures = [],
        string $attendance = '—'
    ): string {
        $parent  = $student->parents->first();
        $photoUrl = $student->profile_pic
            ? url(Storage::url($student->profile_pic))
            : url('dist/assets/img/user.jpg');

        // 1st / 2nd / 3rd / 4th … for position.
        $ordinal = function ($n): string {
            $n = (int) $n;
            if ($n <= 0) return '';
            $suffix = ['th', 'st', 'nd', 'rd'];
            $mod = $n % 100;
            return $n . ($suffix[($mod - 20) % 10] ?? $suffix[$mod] ?? $suffix[0]);
        };

        $fmtDate = fn ($d) => $d ? Carbon::parse($d)->format('d F Y') : '';

        $map = [
            // ── Student identity ──
            '{name}'              => trim($student->name . ' ' . $student->last_name),
            '{first_name}'        => $student->name ?? '',
            '{last_name}'         => $student->last_name ?? '',
            '{gender}'            => ucfirst($student->gender ?? ''),
            '{father_name}'       => $parent ? trim(($parent->name ?? '') . ' ' . ($parent->last_name ?? '')) : '',
            '{mother_name}'       => $student->mother_name ?? '',
            '{register_no}'       => $student->admission_number ?? '',
            '{roll}'              => $student->roll_number ?? '',
            '{class}'             => $student->class_name ?? '',
            '{section}'           => $student->section_name ?? '',
            '{birthday}'          => $fmtDate($student->date_of_birth ?? null),
            '{admission_date}'    => $fmtDate($student->admission_date ?? null),
            '{email}'             => $student->email ?? '',
            '{mobileno}'          => $student->mobile_number ?? '',
            '{blood_group}'       => $student->blood_group ?? '',
            '{religion}'          => $student->religion ?? '',
            '{caste}'             => $student->caste ?? '',
            '{category}'          => $student->category ?? '',
            '{present_address}'   => $student->present_address ?? ($student->address ?? ''),
            '{permanent_address}' => $student->permanent_address ?? '',
            '{student_photo}'     => "<img src=\"{$photoUrl}\" alt=\"\" style=\"width:80px;height:96px;object-fit:cover;\">",

            // ── Exam / result ──
            '{academic_session}'  => $session,
            '{exam_name}'         => $exam->name ?? '',
            '{print_date}'        => $printDate,
            '{position}'          => $ordinal($position),
            '{result}'            => $marksResult['is_pass'] ? 'PASS' : 'FAIL',
            '{gpa}'               => $marksResult['gpa_label'] ?? '',
            '{cumulative_average}'=> $marksResult['gpa_label'] ?? '',
            '{percentage}'        => $marksResult['percentage'] ? number_format($marksResult['percentage'], 1) . '%' : '',
            '{attendance_percentage}' => $attendance,
            '{class_average}'     => '',
            '{subject_position}'  => '',
            '{grading_scale}'     => '',
            '{remark}'            => $marksResult['is_pass'] ? 'Promoted' : 'Needs Improvement',
            '{teacher_comments}'  => '',
            '{principal_comments}'=> '',
            '{marks_table}'       => '', // print view renders the marks table itself

            // ── Branding / signatures (logo is a URL — templates wrap it in <img src="{logo}">) ──
            '{logo}'              => $logoUrl,
            '{left_signature}'    => $signatures['left']   ?? '',
            '{middle_signature}'  => $signatures['middle'] ?? '',
            '{right_signature}'   => $signatures['right']  ?? '',
            '{institute_name}'      => $school['institute_name'],
            '{institute_address}'   => $school['institute_address'],
            '{institute_email}'     => $school['institute_email'],
            '{institute_mobile_no}' => $school['institute_mobile_no'],
        ];

        // XSS guard — keep only safe layout tags (img allowed for logo/photo/signatures).
        $allowedTags = '<p><br><b><strong><i><em><u><span><div><h1><h2><h3><h4><ul><ol><li><table><tr><td><th><thead><tbody><img>';
        $html = strip_tags($html, $allowedTags);

        $html = str_replace(array_keys($map), array_values($map), $html);

        // Final sweep: drop any unmapped {token} so nothing leaks as literal text.
        return preg_replace('/\{[a-z0-9_]+\}/i', '', $html);
    }

    // ── Build Marks Data ──────────────────────────────────────────────────────

    private function buildMarksData($marks, $subjects, array $scheme, ?string $gradingSystem = null): array
    {
        $subjectResults = [];
        $totalObtained  = 0;
        $totalFull      = 0;
        $failCount      = 0;
        $absentCount    = 0;
        $gpaInput       = [];

        foreach ($subjects as $subject) {
            // Find mark for this subject's exam_schedule
            $mark = $marks->firstWhere('exam_schedule_id', $subject->exam_schedule_id ?? $subject->id);

            // Full/pass come from the exam scheme (uniform), like the Marks Register.
            $thFull  = (float) ($scheme['theory_full']    ?? $subject->theory_full_marks    ?? 75);
            $prFull  = (float) ($scheme['practical_full'] ?? $subject->practical_full_marks ?? 25);
            $thPass  = (float) ($scheme['theory_pass']    ?? $subject->theory_pass_marks    ?? $thFull * 0.35);
            $prPass  = (float) ($scheme['practical_pass'] ?? $subject->practical_pass_marks ?? $prFull * 0.40);
            $credits = (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0)) ?: ($subject->credit_hour ?? 4);

            $absent    = (bool)  ($mark?->is_absent ?? false);
            $theory    = $absent ? 0 : (float) ($mark?->theory_obtained    ?? 0);
            $practical = $absent ? 0 : (float) ($mark?->practical_obtained ?? 0);

            // GradingService::gradeSubject returns: letter_grade, grade_point, passed, …
            $g = $this->grader->gradeSubject(
                $theory, $practical, $thFull, $prFull, (float) $credits,
                $absent, $thPass, $prPass, $gradingSystem
            );

            if (! ($g['passed'] ?? false)) $failCount++;
            if ($absent)                   $absentCount++;
            $totalObtained += $theory + $practical;
            $totalFull     += $thFull + $prFull;

            $subjectResults[] = [
                'subject_name'  => $subject->subject_name ?? $subject->name ?? 'Subject',
                'subject_type'  => $subject->subject_type ?? $subject->type ?? 'theory',
                'theory'        => $theory,
                'practical'     => $practical,
                'full_marks'    => $thFull + $prFull,
                'credit_hour'   => $credits,
                'grade'         => $g['letter_grade'] ?? '—',
                'grade_point'   => $g['grade_point']  ?? 0,
                'pass'          => $g['passed']       ?? false,
                'absent'        => $absent,
            ];

            $gpaInput[] = [
                'letter_grade' => $g['letter_grade'] ?? 'NG',
                'grade_point'  => $g['grade_point']  ?? 0,
                'credit_hour'  => $credits,
            ];
        }

        $percentage = $totalFull > 0 ? round($totalObtained / $totalFull * 100, 2) : 0;
        $gpaResult  = $this->grader->calculateGpa($gpaInput);   // ['gpa' => float, 'status' => 'Graded'|'NG']
        $isNg       = ($gpaResult['status'] ?? 'NG') === 'NG';

        return [
            'subject_results' => $subjectResults,
            'total_obtained'  => $totalObtained,
            'total_full'      => $totalFull,
            'percentage'      => $percentage,
            'gpa'             => $isNg ? 0.0 : (float) $gpaResult['gpa'],   // numeric for print.blade
            'gpa_label'       => $isNg ? 'NG' : number_format((float) $gpaResult['gpa'], 2),
            'is_pass'         => $failCount === 0 && $absentCount === 0,
            'fail_count'      => $failCount,
            'absent_count'    => $absentCount,
        ];
    }
}
