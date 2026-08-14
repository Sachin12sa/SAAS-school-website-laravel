<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\ClassModel;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\RankingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Positions — Exam Master's "Generate Position", on V2 results.
 *
 * V2 already ranks: RankingService runs inside every calculation, so positions
 * exist the moment results do. What was missing was a place to LOOK at them.
 * A school reads positions as a list — first, second, third — publishes it, and
 * prints it, and none of that was possible without opening the ledger and
 * reading a rank column buried among twenty others.
 *
 * This screen deliberately does NOT rank. Re-running is offered, but it calls
 * the same RankingService the calculation does. A second implementation of "who
 * came first" is how a school ends up with two answers.
 */
class AssessmentPositionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private RankingService $ranking,
        private AuditService $audit,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $assessment = $request->filled('assessment')
            ? Assessment::current()->find($request->integer('assessment'))
            : null;

        $classId   = $request->integer('class') ?: null;
        $sectionId = $request->integer('section') ?: null;

        return view('tenant.sms.admin.assessment.positions', [
            'header_title' => 'Positions',
            'assessment'   => $assessment,
            'assessments'  => Assessment::current()
                                ->whereNotIn('status', [AssessmentStatus::Draft->value])
                                ->orderByDesc('id')->get(['id', 'name', 'status']),
            'classes'      => ClassModel::getClass(),
            'classId'      => $classId,
            'sectionId'    => $sectionId,
            // Read directly: Assessment has no relation for it, and adding one
            // just for a label would be a relation nothing else uses.
            'rule'         => $assessment?->ranking_rule_id
                                ? \App\Models\Assessment\RankingRule::find($assessment->ranking_rule_id)
                                : null,
            'rows'         => $assessment ? $this->rows($assessment, $classId, $sectionId) : collect(),
            'canRank'      => $assessment && $request->user()->can('calculate', $assessment),
        ]);
    }

    /**
     * Re-run ranking after marks changed.
     *
     * Calls RankingService, the same one calculation uses. Ranking is
     * idempotent — it clears and reassigns — so running it twice is harmless,
     * which is why this needs no guard of its own.
     */
    public function regenerate(Request $request, Assessment $assessment)
    {
        $this->authorize('calculate', $assessment);

        $out = $this->ranking->rank($assessment);

        $this->audit->record(
            action: 'ranked', assessment: $assessment, actor: $request->user(),
            after: ['ranked' => $out['ranked'], 'groups' => $out['groups'], 'scope' => $out['scope']],
        );

        if ($out['ranked'] === 0) {
            // Two very different reasons, and the fix differs.
            return back()->with('error', $out['scope'] === null
                ? 'Ranking is switched off for this assessment — turn it on under Setup → Result rules.'
                : 'Nothing to rank yet. Calculate the results first.');
        }

        return back()->with('success', sprintf(
            '%d student(s) ranked across %d group(s), by %s.',
            $out['ranked'], $out['groups'], $out['scope']
        ));
    }

    /** Positions as a printable list — the form a school actually posts. */
    public function export(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $rows = $this->rows($assessment, $request->integer('class') ?: null, $request->integer('section') ?: null);
        $name = Str::slug($assessment->name.'-positions').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Position', 'Roll', 'Admission', 'Student', 'Total', 'Out of', 'Percentage', 'GPA', 'Grade', 'Result', 'Ranked among']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->rank ?? '',
                    $r->student->roll_number ?? '',
                    $r->student->admission_number ?? '',
                    trim(($r->student->name ?? '').' '.($r->student->last_name ?? '')),
                    $r->total_obtained,
                    $r->total_full_marks,
                    $r->percentage,
                    $r->gpa ?? '',
                    $r->grade ?? '',
                    // Null is "no pass rule was configured" and must not print
                    // as FAIL on a list that goes on a noticeboard.
                    $r->is_pass === null ? '' : ($r->is_pass ? 'PASS' : 'FAIL'),
                    $r->rank_scope ?? '',
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Ranked first, then everyone else.
     *
     * Unranked students are NOT hidden. A child excluded from the order — all
     * subjects absent, a withheld result, ranking that skips failures — is
     * exactly who a teacher goes looking for on this screen, and dropping them
     * would make the list quietly disagree with the register.
     */
    private function rows(Assessment $assessment, ?int $classId, ?int $sectionId)
    {
        return AssessmentResult::forAssessment($assessment->id)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->with('student:id,name,last_name,roll_number,admission_number')
            ->orderByRaw('CASE WHEN `rank` IS NULL THEN 1 ELSE 0 END')
            ->orderBy('rank')
            ->orderByDesc('percentage')
            ->get();
    }
}
