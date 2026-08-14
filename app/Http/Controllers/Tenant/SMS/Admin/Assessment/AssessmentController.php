<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Requests\Assessment\StoreAssessmentRequest;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\CalculationProfile;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\RemarkRule;
use App\Models\Assessment\ResultVersion;
use App\Models\ClassModel;
use App\Models\ExamTerm;
use App\Models\Subject;
use App\Models\GradeScale;
use App\Services\Assessment\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Assessments — list, create, view.
 *
 * Thin by design: validation lives in the FormRequest, authorization in
 * AssessmentPolicy, and every state change in ResultGovernanceService.
 */
class AssessmentController extends Controller
{
    // The project's base Controller is empty, so the trait is pulled in here
    // rather than on the base class, which would change every controller.
    use AuthorizesRequests;

    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $assessments = Assessment::active()
            ->with('term')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            // V1's list filtered by date and V2's did not. A school with three
            // years of assessments needs it to find last Poush's terminal.
            ->when($request->filled('from'), fn ($q) => $q->whereDate('start_date', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->string('to')))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.sms.admin.assessment.index', [
            'header_title' => 'Assessments',
            'assessments'  => $assessments,
            'types'        => AssessmentType::options(),
            'statuses'     => AssessmentStatus::options(),
            'filters'      => $request->only(['type', 'status', 'q', 'from', 'to']),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Assessment::class);

        return view('tenant.sms.admin.assessment.create', $this->formData() + [
            'header_title' => 'Create Assessment',
            'assessment'   => new Assessment(),
        ]);
    }

    public function store(StoreAssessmentRequest $request)
    {
        $assessment = DB::transaction(function () use ($request) {
            $assessment = Assessment::create($request->safe()->except('class_ids') + [
                'created_by' => $request->user()->id,
            ]);

            foreach ($request->input('class_ids', []) as $classId) {
                AssessmentScope::create([
                    'assessment_id' => $assessment->id,
                    'class_id'      => (int) $classId,
                ]);
            }

            return $assessment;
        });

        $this->audit->record(
            action: 'create',
            assessment: $assessment,
            actor: $request->user(),
            after: ['name' => $assessment->name, 'type' => $assessment->type->value],
        );

        return redirect()
            ->route('admin.assessment.show', ['assessment' => $assessment->id])
            ->with('success', 'Assessment created. Add subjects, then enter marks.');
    }

    /**
     * One assessment: its setup, the result table and the governance actions
     * available from its current state.
     */
    public function show(Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $results = AssessmentResult::forAssessment($assessment->id)
            ->with('student:id,name,last_name,admission_number')
            ->orderByRaw('CASE WHEN `rank` IS NULL THEN 1 ELSE 0 END')
            ->orderBy('rank')
            ->orderByDesc('percentage')
            ->get();

        $assessment->load(['subjects.components', 'subjects.subject', 'scopes.classRoom', 'term']);

        return view('tenant.sms.admin.assessment.show', [
            'header_title' => $assessment->name,
            'assessment'   => $assessment,
            'results'      => $results,
            // What this type still needs, and why. Same source the Calculate
            // guard refuses on, so the checklist and the rule agree.
            'readiness'    => app(\App\Services\Assessment\ReadinessService::class)->check($assessment),
            // Queried here, not in the blade: the view had its own
            // Subject::orderBy()->get() with no active/deleted filter.
            'subjectOptions' => Subject::where('is_delete', 0)
                                    ->whereNotIn('id', $assessment->subjects->pluck('subject_id'))
                                    ->orderBy('name')
                                    ->get(['id', 'name', 'code',
                                           'theory_full_marks', 'theory_pass_marks',
                                           'practical_full_marks', 'practical_pass_marks',
                                           'theory_credit_hour', 'practical_credit_hour',
                                           'credit_hour', 'calculate_marks']),
            // The school already records which subjects each class studies —
            // offer them rather than making an exam officer retype the list.
            'availableFromClass' => app(\App\Services\Assessment\SubjectSyncService::class)->available($assessment),
            'classOptions'   => ClassModel::getClass(),
            'sectionOptions' => \App\Models\ClassSectionModel::where('is_delete', 0)
                                    ->orderBy('name')->get(['id', 'name', 'class_id']),
            'versions'     => ResultVersion::where('assessment_id', $assessment->id)
                                ->orderByDesc('version')->get(),
            // Which buttons to show — the policy decides, not the view.
            'can'          => $this->availableActions($assessment),
        ]);
    }

    public function destroy(Request $request, Assessment $assessment)
    {
        $this->authorize('delete', $assessment);

        $assessment->update(['is_delete' => true]);

        $this->audit->record(
            action: 'cancel',
            assessment: $assessment,
            actor: $request->user(),
            reason: 'Deleted while in draft',
        );

        return redirect()->route('admin.assessment.index')
            ->with('success', 'Assessment deleted.');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Ask the policy once, in one place, instead of scattering @can checks
     * through the blade. Keeps the button row honest about state as well as role.
     *
     * @return array<string,bool>
     */
    private function availableActions(Assessment $assessment): array
    {
        $abilities = [
            'update', 'delete', 'enterMarks', 'calculate', 'verify',
            'returnForCorrection', 'approve', 'publish', 'withhold', 'correct',
            'cancel', 'export',
        ];

        return collect($abilities)
            ->mapWithKeys(fn (string $a) => [$a => request()->user()?->can($a, $assessment) ?? false])
            ->all();
    }

    private function formData(): array
    {
        return [
            'types'        => AssessmentType::options(),
            'terms'        => ExamTerm::orderBy('id')->get(),
            'classes'      => ClassModel::getClass(),
            'gradingSystems' => GradeScale::orderByDesc('is_default')->orderBy('name')->get(),
            'profiles'     => CalculationProfile::orderBy('name')->get(),
            'passRules'    => PassRule::orderBy('name')->get(),
            'gpaRules'     => GpaRule::orderBy('name')->get(),
            'rankingRules' => RankingRule::orderBy('name')->get(),
            'remarkRules'  => RemarkRule::orderBy('name')->get(),
        ];
    }
}
