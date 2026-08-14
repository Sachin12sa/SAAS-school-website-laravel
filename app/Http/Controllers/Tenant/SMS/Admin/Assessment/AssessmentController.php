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
use App\Models\GradeScale;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\SubjectSyncService;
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
            ->withCount('subjects')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            // V1's list filtered by date and V2's did not. A school with three
            // years of assessments needs it to find last Poush's terminal.
            ->when($request->filled('from'), fn ($q) => $q->whereDate('start_date', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->string('to')))
            ->when($request->filled('term'), fn ($q) => $q->where('exam_term_id', $request->integer('term')))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.sms.admin.assessment.index', [
            'header_title' => 'Assessments',
            'assessments'  => $assessments,
            'types'        => AssessmentType::options(),
            'statuses'     => AssessmentStatus::options(),
            // The house data-table renders selects from a value => label map.
            'termOptions'  => ExamTerm::orderBy('sort_order')->orderBy('id')->pluck('name', 'id')->all(),
            'filters'      => $request->only(['type', 'status', 'q', 'from', 'to', 'term']),
        ]);
    }

    /**
     * CSV of the current filter.
     *
     * Every list in this system offers an export and no V2 screen did. Exports
     * the FILTERED set, not everything: a coordinator who has narrowed to one
     * term expects that term, and silently handing back three years of
     * assessments is the kind of surprise that gets pasted into a report.
     */
    public function export(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $rows = Assessment::active()
            ->with('term')
            ->withCount('subjects')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('term'), fn ($q) => $q->where('exam_term_id', $request->integer('term')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('start_date', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->string('to')))
            ->orderByDesc('id')
            ->get();

        $filename = 'assessments-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Type', 'Term', 'Starts (B.S.)', 'Ends (B.S.)', 'Subjects', 'Status', 'Published (B.S.)']);

            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->name,
                    $a->type->label(),
                    $a->term->name ?? '',
                    // B.S. in the file too — the figures a school pastes into a
                    // report should match the dates on its own screens.
                    bs_date($a->start_date, 'd M Y'),
                    bs_date($a->end_date, 'd M Y'),
                    $a->subjects_count,
                    $a->status->label(),
                    bs_date($a->published_at, 'd M Y'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function create()
    {
        $this->authorize('create', Assessment::class);

        return view('tenant.sms.admin.assessment.create', $this->formData() + [
            'header_title' => 'Create Assessment',
            'assessment'   => new Assessment(),
        ]);
    }

    /**
     * Edit an assessment's own details.
     *
     * There was no way to do this at all: a typo in the name, the wrong term,
     * a date that moved — any of them meant deleting the assessment and
     * building it again, taking its subjects and any entered marks with it.
     *
     * Scope and subjects are NOT edited here. They have their own screens on
     * the assessment page and the routine, because changing who sits an exam
     * is a different decision from correcting its name.
     */
    public function edit(Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        return view('tenant.sms.admin.assessment.create', $this->formData() + [
            'header_title' => 'Edit — '.$assessment->name,
            'assessment'   => $assessment,
            'editing'      => true,
        ]);
    }

    public function update(StoreAssessmentRequest $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $before = $assessment->only(['name', 'code', 'exam_term_id', 'start_date', 'end_date']);

        // type is deliberately NOT updated. It decides which engine calculates
        // the results, and switching it under an assessment that already has
        // entries would reinterpret marks that were entered under different
        // rules. Changing the KIND of an exam means making a new one.
        $assessment->update($request->safe()->except([
            'class_ids', 'scope_mode', 'sources', 'type',
        ]));

        $this->audit->record(
            action: 'config_change',
            assessment: $assessment,
            actor: $request->user(),
            before: $before,
            after: $assessment->only(['name', 'code', 'exam_term_id', 'start_date', 'end_date']),
            reason: 'Assessment details edited',
        );

        return redirect()
            ->route('admin.assessment.show', $assessment->id)
            ->with('success', 'Assessment updated.');
    }

    public function store(StoreAssessmentRequest $request)
    {
        $assessment = DB::transaction(function () use ($request) {
            $assessment = Assessment::create(
                $request->safe()->except(['class_ids', 'scope_mode', 'sources']) + [
                    'created_by' => $request->user()->id,
                ]
            );

            $this->applyScope($assessment, $request);
            $this->applySources($assessment, $request);

            // The school already recorded which subjects each class studies.
            // Asking again — eighty rows for ten classes, every one a chance to
            // get the full marks wrong — is work this system should not create.
            // A new exam arrives with its papers already on it.
            $assessment->load('scopes');
            $synced = app(SubjectSyncService::class)->sync($assessment);

            return [$assessment, $synced];
        });

        [$assessment, $synced] = $assessment;

        $this->audit->record(
            action: 'create',
            assessment: $assessment,
            actor: $request->user(),
            after: [
                'name' => $assessment->name,
                'type' => $assessment->type->value,
                'subjects_from_classes' => $synced['added'],
            ],
        );

        $message = $synced['added'] > 0
            ? sprintf(
                'Assessment created with %d subject(s), taken from what these classes study.',
                $synced['added']
            )
            // Said plainly, because an exam with no subjects has nothing to
            // enter and the reason is always the same one.
            : 'Assessment created — but none of its classes have subjects assigned yet. '.
              'Assign them under Academics → Class Subjects, or add them on the routine screen.';

        return redirect()
            ->route('admin.assessment.show', ['assessment' => $assessment->id])
            ->with($synced['added'] > 0 ? 'success' : 'error', $message);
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

        $assessment->load([
            'subjects.components', 'subjects.subject',
            'scopes.classRoom', 'scopes.programLevel.program', 'term',
        ]);

        return view('tenant.sms.admin.assessment.show', [
            'header_title' => $assessment->name,
            'assessment'   => $assessment,
            'results'      => $results,
            // What this type still needs, and why. Same source the Calculate
            // guard refuses on, so the checklist and the rule agree.
            'readiness'    => app(\App\Services\Assessment\ReadinessService::class)->check($assessment),
            // When results were last computed, and how long it took. A record
            // nobody can see is only half a record.
            'lastRun'      => \App\Models\Assessment\CalculationRun::where('assessment_id', $assessment->id)
                                    ->with('actor:id,name,last_name')
                                    ->latest('id')->first(),
            // The school already records which subjects each class studies —
            // offer them rather than making an exam officer retype the list.
            'availableFromClass' => app(\App\Services\Assessment\SubjectSyncService::class)->available($assessment),
            'classOptions'   => ClassModel::getClass(),
            // Only where the school actually runs programmes — an ordinary
            // school should never see a "programme level" control it cannot use.
            'levelOptions'   => \App\Models\HigherEd\ProgramLevel::with('program')
                                    ->orderBy('program_id')->orderBy('level_number')->get(),
            'batchOptions'   => \App\Models\HigherEd\Batch::orderBy('name')->get(['id', 'name']),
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
     * Which classes the assessment covers.
     *
     * "K-12", "Higher Education" and "Both" are conveniences over the same
     * thing — a list of classes — rather than a separate concept, so nothing
     * downstream has to know which button was pressed. Ticked classes always
     * win: a school that starts from a group and then adjusts should get what
     * it ticked, not the group.
     */
    private function applyScope(Assessment $assessment, Request $request): void
    {
        $chosen = array_filter(array_map('intval', $request->input('class_ids', [])));

        if ($chosen === []) {
            $chosen = match ($request->input('scope_mode', 'k12')) {
                // Every class is K-12 in this schema; Higher Education is
                // modelled as programs/levels, not classes, so an HE-only
                // assessment starts empty and is scoped on its own page.
                'k12', 'both' => ClassModel::getClass()->pluck('id')->all(),
                default       => [],
            };
        }

        foreach (array_unique($chosen) as $classId) {
            AssessmentScope::create([
                'assessment_id' => $assessment->id,
                'class_id'      => (int) $classId,
            ]);
        }
    }

    /**
     * Source assessments for a combined type, straight from the create form.
     *
     * V1 built weightages on the exam form and V2 made you save first and then
     * find a separate screen. Ignored for every other type — a combined
     * configuration on a terminal exam would be meaningless.
     */
    private function applySources(Assessment $assessment, Request $request): void
    {
        if ($assessment->type !== AssessmentType::Combined) {
            return;
        }

        foreach ($request->input('sources', []) as $row) {
            $sourceId = (int) ($row['assessment_id'] ?? 0);
            $weight   = (float) ($row['weight'] ?? 0);

            // Self-reference is the simplest cycle there is.
            if ($sourceId <= 0 || $sourceId === (int) $assessment->id || $weight <= 0) {
                continue;
            }

            \App\Models\Assessment\AssessmentSource::create([
                'assessment_id'        => $assessment->id,
                'source_assessment_id' => $sourceId,
                'weight'               => $weight,
            ]);
        }
    }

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
            'cancel', 'export', 'lockEntry',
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
            // Candidates for a combined assessment. A combined one cannot be a
            // source of itself or of another combined, or the graph cycles.
            'sourceOptions' => Assessment::active()
                ->where('type', '!=', AssessmentType::Combined->value)
                ->orderByDesc('id')
                ->get(['id', 'name'])
                ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name])
                ->values(),
        ];
    }
}
