<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ResultCorrection;
use App\Services\Assessment\CorrectionException;
use App\Services\Assessment\CorrectionRequestService;
use App\Services\Assessment\EntryException;
use App\Services\Assessment\GovernanceException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Correction requests — the queue, and the two decisions.
 *
 * Asking is authorised per subject (a teacher may ask about their own paper);
 * deciding is authorised per assessment (approving applies the mark and
 * re-freezes a published result, so it takes the authority that publishes one).
 */
class AssessmentCorrectionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private CorrectionRequestService $corrections) {}

    /** The review queue, pending first — it is a worklist, not an archive. */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $corrections = ResultCorrection::with([
                'assessment:id,name,status', 'subject.subject:id,name',
                'component:id,name', 'student:id,name,last_name,roll_number,admission_number',
                'requester:id,name,last_name', 'reviewer:id,name,last_name',
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('assessment'), fn ($q) => $q->where('assessment_id', $request->integer('assessment')))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('tenant.sms.admin.assessment.corrections', [
            'header_title' => 'Correction Requests',
            'corrections'  => $corrections,
            'pending'      => ResultCorrection::pending()->count(),
            'canReview'    => $request->user()->can('manage-assessment-configuration'),
            'filters'      => $request->only(['status', 'assessment']),
            'assessments'  => Assessment::active()->orderByDesc('id')->get(['id', 'name']),
        ]);
    }

    /** A teacher asks. Nothing changes yet. */
    public function store(Request $request, Assessment $assessment)
    {
        $data = $request->validate([
            'assessment_subject_id'   => ['required', 'integer'],
            'assessment_component_id' => ['nullable', 'integer'],
            'student_id'              => ['required', 'integer'],
            'requested_status'        => ['required', Rule::in(array_map(fn ($c) => $c->value, EntryStatus::cases()))],
            'requested_marks'         => ['nullable', 'numeric', 'min:0'],
            'reason'                  => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['reason' => 'reason for the correction']);

        $subject = $assessment->subjects()->with('components')->findOrFail($data['assessment_subject_id']);

        // Per SUBJECT, so a teacher can ask about their own paper and nobody
        // else's. A request changes no marks, which is why the gate here is
        // wider than the one on approving.
        $this->authorize('requestCorrection', $subject);

        $component = $data['assessment_component_id']
            ? AssessmentComponent::find($data['assessment_component_id'])
            : null;

        try {
            $this->corrections->request(
                $subject,
                (int) $data['student_id'],
                isset($data['requested_marks']) ? (float) $data['requested_marks'] : null,
                EntryStatus::from($data['requested_status']),
                $data['reason'],
                $component,
                $request->user(),
            );
        } catch (CorrectionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Correction requested. It will show a change once someone reviews it.');
    }

    public function approve(Request $request, ResultCorrection $correction)
    {
        $this->authorize('reviewCorrection', $correction->assessment);

        $note = $request->input('review_note');

        try {
            $this->corrections->approve($correction, $request->user(), $note);
        } catch (CorrectionException|EntryException|GovernanceException $e) {
            // Every one of these is an expected refusal — a mark above the
            // maximum, a request already reviewed, an assessment that cannot
            // be re-frozen. None is a 500.
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Correction applied and the result brought back into step.');
    }

    public function reject(Request $request, ResultCorrection $correction)
    {
        $this->authorize('reviewCorrection', $correction->assessment);

        $data = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['review_note' => 'reason for rejecting']);

        try {
            $this->corrections->reject($correction, $request->user(), $data['review_note']);
        } catch (CorrectionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Correction rejected, and the reason recorded for whoever raised it.');
    }
}
