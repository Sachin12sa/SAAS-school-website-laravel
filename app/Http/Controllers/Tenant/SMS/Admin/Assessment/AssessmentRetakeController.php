<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\RetakeException;
use App\Services\Assessment\RetakeService;
use App\Services\Assessment\TranscriptService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Supplementary/improvement sittings and the transcript.
 *
 * Creating a retake is setup work (the update ability); reconciling it changes
 * published figures, so it needs the correct ability — the same tier that may
 * correct a published result.
 */
class AssessmentRetakeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private RetakeService $retakes,
        private TranscriptService $transcripts,
        private AuditService $audit,
    ) {}

    /** Eligible students for a retake, or the option to create one. */
    public function index(Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        return view('tenant.sms.admin.assessment.retake', [
            'header_title' => 'Retake — '.$assessment->name,
            'assessment'   => $assessment,
            'parent'       => $assessment->parentAssessment,
            'retakes'      => $assessment->retakes()->get(),
            'eligible'     => $assessment->isRetake() ? $this->retakes->eligible($assessment) : collect(),
            'kinds'        => RetakeService::KINDS,
            'policies'     => RetakeService::POLICIES,
            'canManage'    => request()->user()->can('update', $assessment),
            'canReconcile' => request()->user()->can('correct', $assessment),
        ]);
    }

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('create', Assessment::class);

        $data = $request->validate([
            'kind'   => ['required', Rule::in(array_keys(RetakeService::KINDS))],
            'policy' => ['nullable', Rule::in(array_keys(RetakeService::POLICIES))],
            'name'   => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $retake = $this->retakes->create(
                $assessment, $data['kind'], $data['policy'] ?? null, $request->user(), $data['name'] ?? null
            );
        } catch (RetakeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->audit->record(
            action: 'config_change', assessment: $retake, actor: $request->user(),
            after: ['retake_of' => $assessment->id, 'kind' => $data['kind']],
        );

        return redirect()->route('admin.assessment.show', $retake->id)
            ->with('success', 'Retake created with the same subjects and rules. Enter marks, then publish and reconcile.');
    }

    public function reconcile(Request $request, Assessment $assessment)
    {
        $this->authorize('correct', $assessment);

        try {
            $out = $this->retakes->reconcile($assessment);
        } catch (RetakeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->audit->record(
            action: 'correct', assessment: $assessment, actor: $request->user(),
            after: ['reconciled' => $out['reconciled'], 'policy' => $out['policy']],
            reason: 'Retake reconciled against the original sitting',
        );

        return back()->with('success',
            "Reconciled {$out['reconciled']} result(s) using the “{$out['policy']}” policy. "
            .'The original sitting is marked superseded and remains on the transcript.');
    }

    /** One student's whole published record. */
    public function transcript(Request $request, int $student)
    {
        $this->authorize('viewAny', Assessment::class);

        $data = $this->transcripts->forStudent($student);
        abort_if($data['student'] === null, 404);

        return view('tenant.sms.admin.assessment.transcript', $data + [
            'header_title' => 'Transcript',
            'schoolName'   => tenant('name') ?? 'School',
        ]);
    }
}
