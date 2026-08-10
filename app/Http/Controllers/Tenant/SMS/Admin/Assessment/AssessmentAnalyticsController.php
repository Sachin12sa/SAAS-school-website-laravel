<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AnalyticsService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * The three ledgers — Detail, Result Analysis, Comparative — on V2 results.
 *
 * Thin: AnalyticsService owns every number. These actions authorise, fetch and
 * hand the array to a view.
 */
class AssessmentAnalyticsController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AnalyticsService $analytics) {}

    public function detail(Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        return view('tenant.sms.admin.assessment.ledger', [
            'header_title' => 'Detail Ledger — '.$assessment->name,
            'assessment'   => $assessment,
        ] + $this->analytics->detail($assessment));
    }

    public function analysis(Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        return view('tenant.sms.admin.assessment.analysis', [
            'header_title' => 'Result Analysis — '.$assessment->name,
            'assessment'   => $assessment,
            'analysis'     => $this->analytics->analysis($assessment),
        ]);
    }

    public function comparative(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $ids = array_map('intval', (array) $request->input('ids', []));

        return view('tenant.sms.admin.assessment.comparative', [
            'header_title' => 'Comparative Ledger',
            // Anything calculated onwards can meaningfully be compared.
            'available'    => Assessment::active()
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->orderByDesc('id')->get(['id', 'name', 'status']),
            'selected'     => $ids,
        ] + ($ids !== [] ? $this->analytics->comparative($ids) : ['assessments' => collect(), 'rows' => collect()]));
    }
}
