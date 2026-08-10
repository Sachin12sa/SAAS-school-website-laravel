<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\GovernanceException;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Http\Request;

/**
 * The Result Processing actions: calculate → verify → approve → publish, plus
 * return, withhold and correct.
 *
 * Every method is the same three lines — validate the input, hand the decision
 * to ResultGovernanceService, translate the outcome into a flash message. All
 * of the rules (legal transition, authorisation, audit, versioning) live in the
 * service, so these endpoints cannot drift from a console command or an API
 * that does the same thing.
 */
class AssessmentGovernanceController extends Controller
{
    // The project's base Controller is empty, so the trait is pulled in here
    // rather than on the base class, which would change every controller.
    use AuthorizesRequests;

    public function __construct(private ResultGovernanceService $governance) {}

    public function calculate(Request $request, Assessment $assessment)
    {
        return $this->run(fn () => $this->governance->calculate($assessment, $request->user()),
            fn (array $r) => "Calculated {$r['students']} student result(s)."
        );
    }

    public function verify(Request $request, Assessment $assessment)
    {
        return $this->run(fn () => $this->governance->verify($assessment, $request->user()),
            fn () => 'Results verified. They are ready for approval.'
        );
    }

    public function returnForCorrection(Request $request, Assessment $assessment)
    {
        $reason = $this->requireReason($request, 'Say why the results are being returned.');

        return $this->run(fn () => $this->governance->returnForCorrection($assessment, $reason, $request->user()),
            fn () => 'Results returned for correction.'
        );
    }

    public function approve(Request $request, Assessment $assessment)
    {
        return $this->run(fn () => $this->governance->approve($assessment, $request->user()),
            fn () => 'Results approved. They are not visible to families until published.'
        );
    }

    public function publish(Request $request, Assessment $assessment)
    {
        return $this->run(fn () => $this->governance->publish($assessment, $request->user()),
            fn () => 'Results published. Students and guardians can now see them.'
        );
    }

    public function withhold(Request $request, Assessment $assessment)
    {
        $reason = $this->requireReason($request, 'Say why the results are being withheld.');

        return $this->run(fn () => $this->governance->withhold($assessment, $reason, $request->user()),
            fn () => 'Results withheld.'
        );
    }

    /**
     * Show what a correction would change before anyone commits to it.
     */
    public function previewImpact(Request $request, Assessment $assessment)
    {
        $this->authorize('correct', $assessment);

        $changes = $this->governance->previewImpact($assessment);

        return response()->json([
            'changed_students' => count($changes),
            'changes'          => $changes,
        ]);
    }

    public function correct(Request $request, Assessment $assessment)
    {
        $reason = $this->requireReason($request, 'A correction must record why it was made.');

        return $this->run(fn () => $this->governance->correct($assessment, $reason, $request->user()),
            fn (array $r) => sprintf(
                'Correction applied. Version %d issued; %d student result(s) changed.',
                $r['version'], count($r['changes'])
            )
        );
    }

    // ── Internals ────────────────────────────────────────────────────────────

    private function requireReason(Request $request, string $message): string
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:3', 'max:255']],
            ['reason.required' => $message, 'reason.min' => $message],
        );

        return $data['reason'];
    }

    /**
     * A refused governance action is an expected outcome, not a 500 — the user
     * sees why and the assessment is untouched.
     */
    private function run(callable $action, callable $message)
    {
        try {
            $result = $action();
        } catch (GovernanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message(is_array($result) ? $result : []));
    }
}
