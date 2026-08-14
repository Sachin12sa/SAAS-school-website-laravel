<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\User;
use App\Services\Assessment\DataQualityService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Marks Check — what is probably wrong, before anybody publishes.
 *
 * Everything here is a QUESTION rather than an error. Nothing is blocked and
 * nothing is corrected: every finding can legitimately be the truth, and a
 * screen that refuses to let a school publish a genuinely hard paper would be
 * worse than no screen.
 */
class AssessmentQualityController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private DataQualityService $quality) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $assessment = $request->filled('assessment')
            ? Assessment::current()->find($request->integer('assessment'))
            : null;

        $report = $assessment ? $this->quality->inspect($assessment) : null;

        return view('tenant.sms.admin.assessment.quality', [
            'header_title' => 'Marks Check',
            'assessment'   => $assessment,
            // Anything still changeable. Checking a published exam is closing
            // the gate after the horse: the point of this screen is the window
            // where a fix costs retyping one number.
            'assessments'  => Assessment::current()
                                ->whereNotIn('status', [AssessmentStatus::Cancelled->value])
                                ->orderByDesc('id')->get(['id', 'name', 'status']),
            'report'       => $report,
            // Named, so a finding about one child can be acted on rather than
            // hunted for.
            'students'     => $report
                ? User::whereIn('id', collect($report['checks'])->pluck('student_id')->filter()->unique())
                    ->get(['id', 'name', 'last_name', 'roll_number'])->keyBy('id')
                : collect(),
        ]);
    }
}
