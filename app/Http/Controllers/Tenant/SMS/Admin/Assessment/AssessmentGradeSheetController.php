<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\ClassModel;
use App\Services\Assessment\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The SEE-style grade sheet — Exam Master's last screen without a V2 answer.
 *
 * I nearly did not build this, on the grounds that it looked like the Detail
 * Ledger with different columns. It is not. The ledger is a MARKS document:
 * what each student scored out of what. A grade sheet is a GRADES document, in
 * the shape Nepal's Secondary Education Examination uses — a letter and a grade
 * point per subject, a GPA per student, and the raw marks deliberately absent
 * because that is not what the certificate reports.
 *
 * A school issues both, to different people, for different reasons. Asking
 * first was worth it.
 *
 * It reads ReportService, the same source the marksheets use, so a published
 * grade sheet comes off the FROZEN version and reprints identically forever —
 * and a provisional one is clearly labelled rather than quietly differing.
 */
class AssessmentGradeSheetController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $assessment = $request->filled('assessment')
            ? Assessment::current()->find($request->integer('assessment'))
            : null;

        $classId = $request->integer('class') ?: null;
        $sheet   = $assessment ? $this->build($assessment, $classId) : null;

        return view('tenant.sms.admin.assessment.grade_sheet', [
            'header_title' => 'Grade Sheet',
            'assessment'   => $assessment,
            'assessments'  => Assessment::current()
                                ->whereNotIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Cancelled->value])
                                ->orderByDesc('id')->get(['id', 'name', 'status']),
            'classes'      => ClassModel::getClass(),
            'classId'      => $classId,
            'sheet'        => $sheet,
        ]);
    }

    /** The same sheet as a spreadsheet — grades, not marks. */
    public function export(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $sheet = $this->build($assessment, $request->integer('class') ?: null);
        $name  = Str::slug($assessment->name.'-grade-sheet').'.csv';

        return response()->streamDownload(function () use ($sheet) {
            $out = fopen('php://output', 'w');

            $head = ['Roll', 'Admission', 'Student'];
            foreach ($sheet['subjects'] as $subject) {
                $head[] = $subject.' (Grade)';
                $head[] = $subject.' (GP)';
            }
            array_push($head, 'GPA', 'Overall grade', 'Result');
            fputcsv($out, $head);

            foreach ($sheet['rows'] as $row) {
                $line = [
                    $row['student']->roll_number ?? '',
                    $row['student']->admission_number ?? '',
                    trim(($row['student']->name ?? '').' '.($row['student']->last_name ?? '')),
                ];

                foreach ($sheet['subjects'] as $subject) {
                    $cell = $row['cells'][$subject] ?? null;
                    // A subject not sat has no grade. Printing a dash rather
                    // than an F keeps a certificate-shaped document honest.
                    $line[] = $cell['grade'] ?? '—';
                    $line[] = $cell['gp'] ?? '';
                }

                array_push($line,
                    $row['gpa'] ?? '',
                    $row['grade'] ?? '',
                    $row['is_pass'] === null ? '' : ($row['is_pass'] ? 'PASS' : 'FAIL'),
                );

                fputcsv($out, $line);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Grades per student per subject, from whatever the marksheet would show.
     *
     * Deliberately built on ReportService rather than on the result tables: it
     * already decides frozen-versus-live, and a grade sheet that disagreed with
     * the marksheet issued from the same exam would be indefensible.
     *
     * @return array{final:bool, version:?int, subjects:array<int,string>, rows:array<int,array<string,mixed>>}
     */
    private function build(Assessment $assessment, ?int $classId): array
    {
        $marksheet = $this->reports->classMarksheet($assessment);

        $subjects = [];
        $rows     = [];

        foreach ($marksheet['rows'] as $row) {
            $student = $row['student'];

            if ($classId && (int) ($student->class_id ?? 0) !== $classId) {
                continue;
            }

            $cells = [];

            foreach ($row['subjects'] ?? [] as $subject) {
                $name = $subject['name'] ?? 'Subject';

                if (! in_array($name, $subjects, true)) {
                    $subjects[] = $name;
                }

                $cells[$name] = [
                    'grade'  => $subject['grade'] ?? null,
                    'gp'     => $subject['grade_point'] ?? null,
                    'status' => $subject['status'] ?? null,
                ];
            }

            $rows[] = [
                'student' => $student,
                'cells'   => $cells,
                'gpa'     => $row['gpa'] ?? null,
                'grade'   => $row['grade'] ?? null,
                'is_pass' => $row['is_pass'] ?? null,
            ];
        }

        return [
            'final'    => $marksheet['final'],
            'version'  => $marksheet['version'],
            'subjects' => $subjects,
            'rows'     => $rows,
        ];
    }
}
