<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Marksheets.
 *
 * Reports read a frozen ResultVersion, never the live tables, so what is
 * printed is what was published. Issuing is audited — a school needs to be able
 * to answer "when was this marksheet produced, and by whom".
 */
class AssessmentReportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ReportService $reports,
        private AuditService $audit,
    ) {}

    /** Print-ready marksheets for the whole assessment, or one student. */
    public function marksheet(Request $request, Assessment $assessment)
    {
        $this->authorize('export', $assessment);

        $studentId = $request->integer('student') ?: null;

        $sheet = $studentId
            ? $this->reports->studentMarksheet($assessment, $studentId)
            : $this->reports->classMarksheet($assessment);

        $rows = $studentId
            ? collect(array_filter([$sheet['row'] ?? null]))
            : $sheet['rows'];

        abort_if($rows->isEmpty(), 404, 'No results to print yet.');

        // Only record an issue for the real, final document — a provisional
        // preview is not a marksheet anybody was given.
        if ($sheet['final']) {
            $this->audit->record(
                action: 'report_issue',
                assessment: $assessment,
                actor: $request->user(),
                after: ['version' => $sheet['version'], 'sheets' => $rows->count()],
                entityType: 'marksheet',
            );
        }

        return view('tenant.sms.admin.assessment.marksheet', [
            'header_title' => 'Marksheet — '.$assessment->name,
            'assessment'   => $assessment,
            'sheet'        => $sheet,
            'rows'         => $rows,
            'schoolName'   => tenant('name') ?? 'School',
        ]);
    }
}
