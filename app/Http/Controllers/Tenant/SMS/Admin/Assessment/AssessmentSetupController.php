<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\CalculationProfile;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassCondition;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\RemarkRule;
use App\Models\Assessment\ExamSession;
use App\Models\ExamHall;
use App\Models\ExamMarkDistribution;
use App\Models\ExamTerm;
use App\Models\GradeScale;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\PresetService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Setup — the result rule objects (V2 spec §4).
 *
 * This is school-wide academic policy, configured a few times a year by the
 * admin, so the whole section sits behind the manage-assessment-configuration
 * gate rather than per-action abilities.
 *
 * One deliberate integrity guard: a rule that any assessment references cannot
 * be deleted. Deleting it would silently strip pass/GPA/ranking behaviour from
 * an exam that may already have published results — the delete is refused with
 * a message naming the count instead.
 */
class AssessmentSetupController extends Controller
{
    use AuthorizesRequests;

    /** type slug → [model, assessments FK column] */
    private const TYPES = [
        'pass'    => [PassRule::class,           'pass_rule_id'],
        'gpa'     => [GpaRule::class,            'gpa_rule_id'],
        'ranking' => [RankingRule::class,        'ranking_rule_id'],
        'remark'  => [RemarkRule::class,         'remark_rule_id'],
        'profile' => [CalculationProfile::class, 'calculation_profile_id'],
    ];

    public function __construct(private AuditService $audit) {}

    public function index()
    {
        Gate::authorize('manage-assessment-configuration');

        return view('tenant.sms.admin.assessment.setup', [
            'header_title' => 'Assessment Setup',
            'passRules'    => PassRule::with('conditions')->orderBy('name')->get(),
            'gpaRules'     => GpaRule::orderBy('name')->get(),
            'rankingRules' => RankingRule::orderBy('name')->get(),
            'remarkRules'  => RemarkRule::orderBy('name')->get(),
            'profiles'     => CalculationProfile::orderBy('name')->get(),
            'gradeScales'  => GradeScale::orderByDesc('is_default')->orderBy('name')->get(),
            'terms'        => ExamTerm::orderBy('sort_order')->orderBy('id')->get(),
            // Halls and mark distributions moved here from V1 so Setup owns
            // everything the engine needs — V2 no longer depends on a V1 screen.
            'halls'        => ExamHall::orderBy('hall_no')->get(),
            // Evaluation/CAS types rate against learning outcomes rather than
            // marks, so the curriculum is their mark scheme — school-wide
            // policy, and therefore Setup's business.
            'outcomeCount' => \App\Models\Cas\LearningOutcome::count(),
            'reportTemplates' => \App\Models\MarksheetTemplate::orderByDesc('status')->orderBy('name')->get(),
            'distributions'=> ExamMarkDistribution::orderBy('sort_order')->orderBy('id')->get(),
            // Usage counts so the screen can show which rules are live.
            'usage'        => $this->usageCounts(),
            'presets'      => PresetService::catalogue(),
        ]);
    }

    public function store(Request $request, string $type)
    {
        Gate::authorize('manage-assessment-configuration');
        abort_unless(isset(self::TYPES[$type]), 404);

        $rule = match ($type) {
            'pass'    => $this->storePassRule($request),
            'gpa'     => GpaRule::create($request->validate([
                'name'                      => ['required', 'string', 'max:100'],
                'methodology'               => ['required', Rule::in(array_keys(GpaRule::METHODOLOGIES))],
                'decimals'                  => ['nullable', 'integer', 'between:0,4'],
                'include_optional_subjects' => ['nullable', 'boolean'],
            ]) + ['created_by' => $request->user()->id]),
            'ranking' => RankingRule::create($request->validate([
                'name'           => ['required', 'string', 'max:100'],
                'population'     => ['required', Rule::in(array_keys(RankingRule::POPULATIONS))],
                'metric'         => ['required', Rule::in(array_keys(RankingRule::METRICS))],
                'tie_policy'     => ['required', Rule::in(array_keys(RankingRule::TIE_POLICIES))],
                'include_failed' => ['nullable', 'boolean'],
                'include_absent' => ['nullable', 'boolean'],
            ]) + ['created_by' => $request->user()->id]),
            'remark'  => RemarkRule::create($request->validate([
                'name'   => ['required', 'string', 'max:100'],
                'mode'   => ['required', Rule::in(array_keys(RemarkRule::MODES))],
                'source' => ['required', Rule::in(array_keys(RemarkRule::SOURCES))],
            ]) + ['created_by' => $request->user()->id]),
            'profile' => CalculationProfile::create($request->validate([
                'name'     => ['required', 'string', 'max:100'],
                'method'   => ['required', Rule::in(array_keys(CalculationProfile::METHODS))],
                'rounding' => ['required', Rule::in(CalculationProfile::ROUNDING)],
                'decimals' => ['nullable', 'integer', 'between:0,4'],
            ]) + ['created_by' => $request->user()->id]),
        };

        $this->audit->record(
            action: 'config_change', actor: $request->user(),
            after: ['created' => $type.' rule', 'name' => $rule->name],
            entityType: get_class($rule), entityId: $rule->id,
        );

        return back()->with('success', ucfirst($type).' rule created.');
    }

    public function destroy(Request $request, string $type, int $id)
    {
        Gate::authorize('manage-assessment-configuration');
        abort_unless(isset(self::TYPES[$type]), 404);

        [$model, $column] = self::TYPES[$type];
        $rule = $model::findOrFail($id);

        // The integrity guard: never orphan an assessment's configuration.
        $inUse = Assessment::active()->where($column, $id)->count();
        if ($inUse > 0) {
            return back()->with('error', sprintf(
                '"%s" is used by %d assessment(s) and cannot be deleted. Detach it from them first.',
                $rule->name, $inUse
            ));
        }

        DB::transaction(function () use ($type, $rule) {
            if ($type === 'pass') {
                PassCondition::where('pass_rule_id', $rule->id)->delete();
            }
            $rule->delete();
        });

        $this->audit->record(
            action: 'config_change', actor: $request->user(),
            before: ['deleted' => $type.' rule', 'name' => $rule->name],
            entityType: get_class($rule), entityId: $rule->id,
        );

        return back()->with('success', 'Rule deleted.');
    }

    /** Exactly one default per rule type — mirrors GradeScale::makeDefault(). */
    public function makeDefault(Request $request, string $type, int $id)
    {
        Gate::authorize('manage-assessment-configuration');
        abort_unless(isset(self::TYPES[$type]), 404);

        [$model] = self::TYPES[$type];
        $rule = $model::findOrFail($id);

        $model::where('id', '!=', $rule->id)->update(['is_default' => false]);
        $rule->update(['is_default' => true]);

        return back()->with('success', '"'.$rule->name.'" is now the default.');
    }

    /**
     * Apply a setup preset — "templates over blank pages". Additive and
     * idempotent by name, so pressing twice (or applying two presets) can never
     * destroy configuration the school already has.
     */
    public function applyPreset(Request $request, PresetService $presets)
    {
        Gate::authorize('manage-assessment-configuration');

        $data = $request->validate([
            'preset' => ['required', Rule::in(array_keys(PresetService::catalogue()))],
        ]);

        $created = $presets->apply($data['preset'], $request->user());

        $this->audit->record(
            action: 'config_change', actor: $request->user(),
            after: ['preset' => $data['preset'], 'created' => $created],
        );

        return back()->with(
            'success',
            $created === []
                ? 'Everything in that preset already exists — nothing changed.'
                : 'Preset applied: '.implode('; ', $created).'.'
        );
    }

    // ── Assessment terms (MODIFY of V1 exam_term — same table, V2 home) ──────

    public function storeTerm(Request $request)
    {
        Gate::authorize('manage-assessment-configuration');

        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);

        ExamTerm::create([
            'name'       => $data['name'],
            'sort_order' => (int) ExamTerm::max('sort_order') + 1,
            'status'     => 1,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Term created.');
    }

    public function destroyTerm(Request $request, int $id)
    {
        Gate::authorize('manage-assessment-configuration');

        $term = ExamTerm::findOrFail($id);

        // The same table serves V1 exams and V2 assessments — both must be
        // clear before a term can go.
        $inUse = Assessment::active()->where('exam_term_id', $id)->count()
            + \App\Models\ExamModel::where('exam_term_id', $id)->where('is_delete', 0)->count();

        if ($inUse > 0) {
            return back()->with('error',
                "\"{$term->name}\" is used by {$inUse} exam(s)/assessment(s) and cannot be deleted.");
        }

        $term->delete();

        return back()->with('success', 'Term deleted.');
    }

    // ── Exam halls (MODIFY of V1 exam_hall — same table, V2 home) ────────────

    /**
     * Halls are the physical inventory that exam sessions and seat plans draw
     * on. V2 consumed them from day one but had no way to create one, so the
     * engine still depended on a V1 screen to function. This is that screen's
     * V2 home; the table is unchanged, so existing halls carry over untouched.
     */
    public function storeHall(Request $request)
    {
        Gate::authorize('manage-assessment-configuration');

        $data = $request->validate([
            'id'          => ['nullable', 'integer'],
            'hall_no'     => ['required', 'string', 'max:50'],
            'no_of_seats' => ['required', 'integer', 'min:1', 'max:2000'],
        ]);

        $hall = $request->filled('id')
            ? tap(ExamHall::findOrFail((int) $data['id']))->update($data)
            : ExamHall::create($data + ['status' => 1, 'created_by' => $request->user()->id]);

        $this->audit->record(
            action: 'config_change', actor: $request->user(),
            after: ['hall' => $hall->hall_no, 'seats' => $hall->no_of_seats],
            entityType: ExamHall::class, entityId: $hall->id,
        );

        return back()->with('success', 'Exam hall saved.');
    }

    public function destroyHall(Request $request, int $id)
    {
        Gate::authorize('manage-assessment-configuration');

        $hall = ExamHall::findOrFail($id);

        // A hall already used by a scheduled session must not vanish — the
        // session would then name a room that no longer exists, and the seat
        // plan printed for it would be unexplainable.
        $inUse = ExamSession::where('exam_hall_id', $id)->count();
        if ($inUse > 0) {
            return back()->with('error', sprintf(
                'Hall "%s" is used by %d exam session(s) and cannot be deleted.',
                $hall->hall_no, $inUse
            ));
        }

        $hall->delete();

        return back()->with('success', 'Exam hall deleted.');
    }

    // ── Mark distribution (MODIFY of V1 mark_distribution) ───────────────────

    /**
     * A named, reusable component definition — "Theory 75/26", "Practical
     * 25/10". V2 defines components per assessment, which is right, but with no
     * library a school retypes the same four rows for every subject of every
     * exam. These are the defaults those rows are built from.
     */
    public function storeDistribution(Request $request)
    {
        Gate::authorize('manage-assessment-configuration');

        $data = $request->validate([
            'id'         => ['nullable', 'integer'],
            'name'       => ['required', 'string', 'max:80'],
            'component'  => ['required', Rule::in(['theory', 'practical'])],
            'full_marks' => ['required', 'numeric', 'min:0', 'max:999'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $request->filled('id')
            ? ExamMarkDistribution::findOrFail((int) $data['id'])->update($data)
            : ExamMarkDistribution::create($data + ['status' => true, 'created_by' => $request->user()->id]);

        return back()->with('success', 'Mark distribution saved.');
    }

    public function destroyDistribution(Request $request, int $id)
    {
        Gate::authorize('manage-assessment-configuration');

        // Nothing references these by id — they are copied into a subject's
        // components at creation time — so deleting one cannot orphan anything.
        ExamMarkDistribution::findOrFail($id)->delete();

        return back()->with('success', 'Mark distribution deleted.');
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * A pass rule arrives with up to a handful of condition rows; blank rows
     * (no target chosen) are simply ignored so the form needs no JavaScript.
     */
    private function storePassRule(Request $request): PassRule
    {
        $data = $request->validate([
            'name'                     => ['required', 'string', 'max:100'],
            'logic'                    => ['required', Rule::in([PassRule::LOGIC_ALL, PassRule::LOGIC_ANY])],
            'ng_treatment'             => ['required', Rule::in([PassRule::NG_IGNORE, PassRule::NG_FAIL, PassRule::NG_INCOMPLETE])],
            'conditions'               => ['nullable', 'array', 'max:6'],
            'conditions.*.target'      => ['nullable', Rule::in(array_keys(PassCondition::TARGETS))],
            'conditions.*.component_type' => ['nullable', 'string', 'max:30'],
            'conditions.*.comparator'  => ['nullable', Rule::in(['gte', 'gt'])],
            'conditions.*.value_type'  => ['nullable', Rule::in(['marks', 'percent'])],
            'conditions.*.value'       => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($data, $request) {
            $rule = PassRule::create([
                'name'         => $data['name'],
                'logic'        => $data['logic'],
                'ng_treatment' => $data['ng_treatment'],
                'created_by'   => $request->user()->id,
            ]);

            $order = 0;
            foreach ($data['conditions'] ?? [] as $row) {
                if (($row['target'] ?? '') === '' || ($row['value'] ?? '') === '' || $row['value'] === null) {
                    continue;   // blank slot in the form
                }

                PassCondition::create([
                    'pass_rule_id'   => $rule->id,
                    'target'         => $row['target'],
                    'component_type' => $row['target'] === 'component' ? ($row['component_type'] ?? null) : null,
                    'comparator'     => $row['comparator'] ?? 'gte',
                    'value_type'     => $row['value_type'] ?? 'marks',
                    'value'          => (float) $row['value'],
                    'sort_order'     => $order++,
                ]);
            }

            return $rule;
        });
    }

    /** @return array<string,array<int,int>> type => [rule id => assessments using it] */
    private function usageCounts(): array
    {
        $usage = [];
        foreach (self::TYPES as $type => [, $column]) {
            $usage[$type] = Assessment::active()
                ->whereNotNull($column)
                ->select($column, DB::raw('COUNT(*) as n'))
                ->groupBy($column)
                ->pluck('n', $column)
                ->all();
        }

        return $usage;
    }
}
