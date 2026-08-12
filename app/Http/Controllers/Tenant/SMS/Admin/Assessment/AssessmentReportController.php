<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AuditService;
use App\Models\MarksheetTemplate;
use App\Services\Assessment\ReportCardService;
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
        private ReportCardService $cards,
    ) {}

    /**
     * Choose a template, then print branded report cards.
     *
     * The marksheet below is the engine's own plain table — useful to check a
     * result. This is the document a school actually issues: its letterhead,
     * logo, signatures and page size, from a design it already made in the
     * Report Card Builder.
     */
    public function reportCard(Request $request, Assessment $assessment)
    {
        $this->authorize('export', $assessment);

        $templates = MarksheetTemplate::orderByDesc('status')->orderBy('name')->get();

        if ($templates->isEmpty()) {
            return redirect()->route('admin.assessment.show', $assessment->id)
                ->with('error', 'No report card design yet — build one in Setup → Report card designs first.');
        }

        $template = $request->filled('template')
            ? $templates->firstWhere('id', $request->integer('template'))
            : $templates->first();

        abort_if($template === null, 404);

        $studentIds = array_filter(array_map('intval', (array) $request->input('students', [])));

        $payload = $this->cards->build($assessment, $template, $studentIds);

        if ($payload['cards']->isEmpty()) {
            return redirect()->route('admin.assessment.show', $assessment->id)
                ->with('error', 'No results to print yet. Calculate the results first.');
        }

        // Only a real, published document counts as issued — a provisional
        // preview is not a report card anybody was given.
        if ($payload['final']) {
            $this->audit->record(
                action: 'report_issue',
                assessment: $assessment,
                actor: $request->user(),
                after: [
                    'version'  => $payload['version'],
                    'template' => $template->name,
                    'cards'    => $payload['cards']->count(),
                ],
                entityType: 'report_card',
            );
        }

        return view('tenant.sms.admin.assessment.report_card', $payload);
    }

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
