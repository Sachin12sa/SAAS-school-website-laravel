<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Cas;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\Cas\CurriculumUnit;
use App\Models\ClassModel;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Cas\CasResultService;
use Illuminate\Http\Request;

/**
 * CAS Reports — the two official CDC output formats:
 *  - Annex 3: per-student unit record sheet (both assessment passes + unit %)
 *  - Annex 4: annual progress report (attendance + per-subject overall level)
 */
class CasReportController extends Controller
{
    public function __construct(private readonly CasResultService $results) {}

    /** Unit record sheet (Annex 3) — one student, one subject, all units. */
    public function unitSheet(Request $request)
    {
        $classId   = (int) $request->get('class_id');
        $subjectId = (int) $request->get('subject_id');
        $studentId = (int) $request->get('student_id');
        $session   = AcademicSessionModel::getCurrent();

        $result  = null;
        $student = null;

        if ($classId && $subjectId && $studentId && $session) {
            $student = User::findOrFail($studentId);
            $result  = $this->results->subjectResult($studentId, $classId, $subjectId, $session->id);
        }

        return view('tenant.sms.admin.cas.unit_sheet', [
            'header_title' => 'CAS Unit Record (Annex 3)',
            'getClass'     => \App\Services\Cas\CasSettings::filterClasses(ClassModel::getClass()),
            'subjects'     => $classId ? $this->results->casSubjects($classId) : collect(),
            'students'     => $classId ? User::getStudentClass($classId) : collect(),
            'classId'      => $classId,
            'subjectId'    => $subjectId,
            'studentId'    => $studentId,
            'student'      => $student,
            'result'       => $result,
            'session'      => $session,
        ]);
    }

    /** Progress report list: whole class at a glance, links to print. */
    public function progress(Request $request)
    {
        $classId = (int) $request->get('class_id');
        $session = AcademicSessionModel::getCurrent();

        $rows = collect();
        $subjects = collect();

        if ($classId && $session) {
            $subjects = $this->results->casSubjects($classId);
            $students = User::getStudentClass($classId);

            $rows = $students->map(function ($student) use ($classId, $session, $subjects) {
                $report = $this->results->progressReport($student->id, $classId, $session->id);

                return [
                    'student'  => $student,
                    'report'   => $report,
                    // Overall = guideline formula across every subject's indicators.
                    'overall'  => $this->overallOf($report),
                ];
            });
        }

        return view('tenant.sms.admin.cas.progress', [
            'header_title' => 'CAS Progress Reports (Annex 4)',
            'getClass'     => \App\Services\Cas\CasSettings::filterClasses(ClassModel::getClass()),
            'classId'      => $classId,
            'subjects'     => $subjects,
            'rows'         => $rows,
            'session'      => $session,
        ]);
    }

    /** Printable Annex-4 progress report for one student (exact CDC format). */
    public function progressPrint(Request $request)
    {
        $classId   = (int) $request->get('class_id');
        $studentId = (int) $request->get('student_id');
        $session   = AcademicSessionModel::getCurrent();

        abort_unless($classId && $studentId && $session, 404);

        $student = User::findOrFail($studentId);
        $report  = $this->results->progressReport($studentId, $classId, $session->id);

        // school_logo may be a relative path OR a /storage/... URL — handle both.
        $rawLogo = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
        $logoUrl = '';
        if ($rawLogo) {
            $logoUrl = str_starts_with($rawLogo, '/') || str_starts_with($rawLogo, 'http')
                ? url($rawLogo)
                : url(\Illuminate\Support\Facades\Storage::url($rawLogo));
        }

        return view('tenant.sms.admin.cas.progress_print', [
            'header_title' => 'प्रगति प्रतिवेदन',
            'student'      => $student,
            'class'        => ClassModel::getSingle($classId),
            'session'      => $session,
            'report'       => $report,
            'overall'      => $this->overallOf($report),
            'school'       => [
                'name'    => SiteSetting::get('school_name') ?: (tenant('name') ?? ''),
                'address' => SiteSetting::get('school_address', ''),
                'logo'    => $logoUrl,
            ],
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Whole-report overall %: guideline formula over ALL rated indicators. */
    private function overallOf(array $report): array
    {
        $sum = 0; $assessed = 0;
        foreach ($report['subjects'] as $row) {
            foreach ($row['units'] as $u) {
                $sum      += $u['sum'];
                $assessed += $u['assessed'];
            }
        }

        $percent = $assessed > 0 ? round($sum / (\App\Services\Cas\CasSettings::maxLevel() * $assessed) * 100, 2) : null;

        return [
            'percent' => $percent,
            'grade'   => $percent !== null ? $this->results->gradeFor($percent) : null,
        ];
    }
}
