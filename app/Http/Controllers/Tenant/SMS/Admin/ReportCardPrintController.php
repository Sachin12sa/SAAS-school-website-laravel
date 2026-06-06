<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ExamModel;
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
            'templates'  => MarksheetTemplate::where('is_delete', 0)->orderBy('name')->get(),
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
            'template_id' => 'required|integer|exists:marksheet_templates,id',
            'exam_id'     => 'required|integer|exists:exams,id',
            'class_id'    => 'required|integer|exists:classes,id',
            'section_id'  => 'nullable|integer|exists:class_sections,id',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:users,id',
        ]);

        $template  = MarksheetTemplate::findOrFail($request->template_id);
        $exam      = ExamModel::findOrFail($request->exam_id);

        // Load students
        $studentQuery = User::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->where('users.user_type', 3)
            ->where('users.is_delete', 0)
            ->where('users.class_id', $request->class_id)
            ->when($request->section_id, fn ($q) => $q->where('users.section_id', $request->section_id))
            ->when(! empty($request->student_ids), fn ($q) => $q->whereIn('users.id', $request->student_ids));

        $students = $studentQuery->orderBy('users.roll_number')->orderBy('users.name')->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'No students found for the selected class/section.');
        }

        // Load ALL marks for this exam at once (prevents N+1)
        $allMarks = MarksRegisterModel::where('exam_id', $request->exam_id)
            ->with('examSchedule.subject')
            ->get()
            ->groupBy('student_id');

        // Load subjects for this exam + class (for column headers)
        $subjects = \App\Models\ExamScheduleModel::getSubject($request->exam_id, $request->class_id, $request->section_id);

        // Load exam positions (if generated)
        $positions = \DB::table('exam_positions')
            ->where('exam_id', $request->exam_id)
            ->where('class_id', $request->class_id)
            ->when($request->section_id, fn ($q) => $q->where('section_id', $request->section_id))
            ->pluck('class_rank', 'student_id');

        // School info for variable substitution
        $schoolInfo = [
            'institute_name'      => SiteSetting::get('institute_name', tenant('name') ?? 'School'),
            'institute_address'   => SiteSetting::get('institute_address', ''),
            'institute_email'     => SiteSetting::get('institute_email', ''),
            'institute_mobile_no' => SiteSetting::get('institute_phone', ''),
        ];

        $printDate   = now()->format('d F Y');
        $sessionName = AcademicSessionModel::getCurrent()?->name ?? '';
        // FIX: school_logo may be stored as relative path OR as /storage/... URL — handle both
        $rawLogo = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
        $logoUrl = '';
        if ($rawLogo) {
            $logoUrl = str_starts_with($rawLogo, '/') || str_starts_with($rawLogo, 'http')
                ? url($rawLogo)
                : url(Storage::url($rawLogo));
        }

        $reportCards = [];

        foreach ($students as $student) {
            $marks       = $allMarks->get($student->id, collect());
            $marksResult = $this->buildMarksData($marks, $subjects, $exam->grading_system ?? 'neb_marks_grade');
            $headerHtml  = $this->substituteVariables(
                $template->header_content ?? '',
                $student, $exam, $sessionName, $printDate,
                $marksResult, $schoolInfo, $logoUrl,
                $positions->get($student->id)
            );
            $footerHtml  = $this->substituteVariables(
                $template->footer_content ?? '',
                $student, $exam, $sessionName, $printDate,
                $marksResult, $schoolInfo, $logoUrl,
                $positions->get($student->id)
            );

            $reportCards[] = compact('student', 'headerHtml', 'footerHtml', 'marksResult', 'marks');
        }

        return view('tenant.sms.admin.report_card.print', compact(
            'template', 'exam', 'subjects', 'reportCards',
            'schoolInfo', 'printDate', 'sessionName'
        ));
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
        mixed  $position
    ): string {
        $parent  = $student->parents->first();
        $photoUrl = $student->profile_pic
            ? url(Storage::url($student->profile_pic))
            : url('dist/assets/img/user.jpg');

        $map = [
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
            '{birthday}'          => $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('d F Y') : '',
            '{email}'             => $student->email ?? '',
            '{mobileno}'          => $student->mobile_number ?? '',
            '{blood_group}'       => $student->blood_group ?? '',
            '{religion}'          => $student->religion ?? '',
            '{academic_session}'  => $session,
            '{exam_name}'         => $exam->name ?? '',
            '{print_date}'        => $printDate,
            '{position}'          => $position ? "Rank: {$position}" : '',
            '{result}'            => $marksResult['is_pass'] ? 'PASS' : 'FAIL',
            '{gpa}'               => $marksResult['gpa'] ?? '',
            '{percentage}'        => $marksResult['percentage'] ? number_format($marksResult['percentage'], 1) . '%' : '',
            '{cumulative_average}'=> $marksResult['percentage'] ? number_format($marksResult['percentage'], 1) . '%' : '',
            '{marks_table}'       => '', // filled separately in the view
            '{student_photo}'     => "<img src=\"{$photoUrl}\" style=\"width:80px;height:100px;object-fit:cover;border-radius:4px;\">",
            '{logo}'              => $logoUrl ? "<img src=\"{$logoUrl}\" style=\"height:60px;\">" : '',
            '{institute_name}'    => $school['institute_name'],
            '{institute_address}' => $school['institute_address'],
            '{institute_email}'   => $school['institute_email'],
            '{institute_mobile_no}' => $school['institute_mobile_no'],
        ];

        // XSS guard
        $allowedTags = '<p><br><b><strong><i><em><u><span><div><h1><h2><h3><h4><ul><ol><li><table><tr><td><th><thead><tbody><img>';
        $html = strip_tags($html, $allowedTags);

        return str_replace(array_keys($map), array_values($map), $html);
    }

    // ── Build Marks Data ──────────────────────────────────────────────────────

    private function buildMarksData($marks, $subjects, string $gradingSystem): array
    {
        $subjectResults = [];
        $totalObtained  = 0;
        $totalFull      = 0;
        $failCount      = 0;
        $absentCount    = 0;

        foreach ($subjects as $subject) {
            // Find mark for this subject's exam_schedule
            $mark = $marks->firstWhere('exam_schedule_id', $subject->exam_schedule_id ?? $subject->id);

            $theory    = (float) ($mark?->theory_obtained    ?? 0);
            $practical = (float) ($mark?->practical_obtained ?? 0);
            $thFull    = (float) ($subject->theory_full_marks    ?? $subject->subject_theory_full_marks    ?? 75);
            $prFull    = (float) ($subject->practical_full_marks ?? $subject->subject_practical_full_marks ?? 25);
            $credits   = (float) ($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0) ?: ($subject->credit_hour ?? 4);
            $thPass    = (float) ($subject->theory_pass_marks    ?? $thFull * 0.35);
            $prPass    = (float) ($subject->practical_pass_marks ?? $prFull * 0.40);
            $absent    = (bool)  ($mark?->is_absent ?? false);

            $gradeResult = $this->grader->gradeSubject(
                $theory, $practical, $thFull, $prFull, $credits,
                $absent, $thPass, $prPass
            );

            if (! $gradeResult['pass'])   $failCount++;
            if ($absent)                  $absentCount++;
            $totalObtained += $theory + $practical;
            $totalFull     += $thFull + $prFull;

            $subjectResults[] = [
                'subject_name'  => $subject->subject_name ?? $subject->name ?? 'Subject',
                'subject_type'  => $subject->subject_type ?? $subject->type ?? 'theory',
                'theory'        => $theory,
                'practical'     => $practical,
                'full_marks'    => $thFull + $prFull,
                'credit_hour'   => $credits,
                'grade'         => $gradeResult['grade']      ?? '—',
                'grade_point'   => $gradeResult['gradePoint'] ?? 0,
                'pass'          => $gradeResult['pass'],
                'absent'        => $absent,
            ];
        }

        $percentage = $totalFull > 0 ? round($totalObtained / $totalFull * 100, 2) : 0;
        $gpa        = $this->grader->calculateGpa(
            collect($subjectResults)->map(fn ($r) => ['grade_point' => $r['grade_point'], 'credit_hour' => $r['credit_hour']])->toArray()
        );

        return [
            'subject_results' => $subjectResults,
            'total_obtained'  => $totalObtained,
            'total_full'      => $totalFull,
            'percentage'      => $percentage,
            'gpa'             => $gpa,
            'is_pass'         => $failCount === 0 && $absentCount === 0,
            'fail_count'      => $failCount,
            'absent_count'    => $absentCount,
        ];
    }
}
