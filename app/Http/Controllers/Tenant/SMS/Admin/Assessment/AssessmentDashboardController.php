<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentResult;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The examination dashboard (V2 spec §25).
 *
 * Answers the four questions an exam coordinator actually has: what is coming
 * up, what is still being entered, what is waiting on me, and what has gone
 * out. Everything here is a work queue — nothing is decorative.
 *
 * Metrics are conditional by design: a Pass Rate is only shown for assessments
 * that have a pass rule, because a school recording marks only has no pass rate
 * and displaying "0%" or "100%" would both be lies.
 */
class AssessmentDashboardController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $counts = Assessment::current()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('tenant.sms.admin.assessment.dashboard', [
            'header_title'  => 'Examination Dashboard',
            'counts'        => $counts,
            'upcoming'      => $this->upcoming(),
            'inProgress'    => $this->inProgress(),
            'pendingVerify' => $this->byStatus(AssessmentStatus::Calculated),
            'pendingApprove'=> $this->byStatus(AssessmentStatus::Approved, AssessmentStatus::Verified),
            'published'     => $this->recentlyPublished(),
            'withheld'      => $this->byStatus(AssessmentStatus::Withheld),
        ]);
    }

    /** Scheduled but not started — the "get ready" queue. */
    private function upcoming()
    {
        return Assessment::current()
            ->whereNotNull('start_date')
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->limit(6)
            ->get(['id', 'name', 'type', 'start_date', 'end_date', 'status']);
    }

    /**
     * Assessments still being entered, with how far each has got.
     *
     * Progress is counted from entry rows: anything still `not_entered` is
     * outstanding. A subject nobody has opened yet contributes no rows at all,
     * so this deliberately reports progress against work started, and the
     * subject count is shown alongside so an untouched subject is visible.
     */
    private function inProgress()
    {
        return Assessment::current()
            ->whereIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Calculated->value])
            ->withCount('subjects')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function (Assessment $assessment) {
                $total = AssessmentEntry::where('assessment_id', $assessment->id)->count();
                $done  = $total - AssessmentEntry::where('assessment_id', $assessment->id)->pending()->count();

                return [
                    'assessment' => $assessment,
                    'total'      => $total,
                    'done'       => $done,
                    'percent'    => $total > 0 ? round($done / $total * 100) : 0,
                ];
            });
    }

    private function byStatus(AssessmentStatus ...$statuses)
    {
        return Assessment::current()
            ->whereIn('status', array_map(fn ($s) => $s->value, $statuses))
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'name', 'type', 'status', 'calculated_at', 'verified_at']);
    }

    /**
     * Published assessments with a headline figure each. Pass rate is included
     * only where a pass rule produced one — is_pass is null when the school has
     * no pass concept, and those results must not be counted as failures.
     */
    private function recentlyPublished()
    {
        return Assessment::current()
            ->where('status', AssessmentStatus::Published->value)
            ->orderByDesc('published_at')
            ->limit(6)
            ->get(['id', 'name', 'type', 'published_at'])
            ->map(function (Assessment $assessment) {
                $rows    = AssessmentResult::forAssessment($assessment->id);
                $total   = (clone $rows)->count();
                $graded  = (clone $rows)->whereNotNull('is_pass')->count();
                $passed  = (clone $rows)->where('is_pass', true)->count();

                return [
                    'assessment' => $assessment,
                    'students'   => $total,
                    // null = this assessment has no pass concept at all
                    'pass_rate'  => $graded > 0 ? round($passed / $graded * 100, 1) : null,
                    'average'    => (clone $rows)->whereNotNull('percentage')->avg('percentage'),
                ];
            });
    }
}
