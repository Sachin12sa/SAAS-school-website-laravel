<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentSource;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\CombinedAssessmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Source configuration for a combined assessment (V2 spec §12).
 *
 * The screen shows Base Exam, Source Assessments, Combination Method and
 * Contribution first — the four things a coordinator actually decides — with
 * the arithmetic left entirely to CombinedAssessmentService.
 */
class AssessmentSourceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CombinedAssessmentService $combined,
        private AuditService $audit,
    ) {}

    public function index(Assessment $assessment)
    {
        $this->authorize('view', $assessment);
        abort_unless($this->combined->handles($assessment), 404,
            'Only a Combined assessment draws from source assessments.');

        $sources = $assessment->sources()->with('sourceAssessment')->get();

        return view('tenant.sms.admin.assessment.sources', [
            'header_title' => 'Sources — '.$assessment->name,
            'assessment'   => $assessment,
            'sources'      => $sources,
            'methods'      => Assessment::COMBINATION_METHODS,
            // Anything with results is eligible; never itself, never something
            // that already draws from this one (which would be circular).
            'available'    => Assessment::active()
                ->where('id', '!=', $assessment->id)
                ->whereNotIn('id', $sources->pluck('source_assessment_id'))
                ->whereNotIn('id', $this->wouldBeCircular($assessment))
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->orderByDesc('id')
                ->get(['id', 'name', 'status']),
            'totalWeight'  => (float) $sources->sum('weight'),
            'canManage'    => request()->user()->can('update', $assessment),
        ]);
    }

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);
        abort_unless($this->combined->handles($assessment), 404);

        $data = $request->validate([
            'source_assessment_id' => ['required', 'integer'],
            'weight'               => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'is_base'              => ['nullable', 'boolean'],
        ]);

        $sourceId = (int) $data['source_assessment_id'];

        if ($sourceId === (int) $assessment->id) {
            return back()->with('error', 'An assessment cannot be its own source.');
        }
        if (in_array($sourceId, $this->wouldBeCircular($assessment), true)) {
            return back()->with('error',
                'That assessment already draws from this one — combining them would be circular.');
        }

        AssessmentSource::updateOrCreate(
            ['assessment_id' => $assessment->id, 'source_assessment_id' => $sourceId],
            [
                'weight'     => $data['weight'] ?? null,
                'is_base'    => (bool) ($data['is_base'] ?? false),
                'sort_order' => (int) AssessmentSource::where('assessment_id', $assessment->id)->max('sort_order') + 1,
            ]
        );

        // Only one base exam — it is what the combined result builds on.
        if (! empty($data['is_base'])) {
            AssessmentSource::where('assessment_id', $assessment->id)
                ->where('source_assessment_id', '!=', $sourceId)
                ->update(['is_base' => false]);
        }

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            after: ['added_source' => $sourceId], entityType: 'assessment_source',
        );

        return back()->with('success', 'Source added.');
    }

    public function update(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);
        abort_unless($this->combined->handles($assessment), 404);

        $data = $request->validate([
            'combination_method' => ['required', Rule::in(array_keys(Assessment::COMBINATION_METHODS))],
            'weights'            => ['nullable', 'array'],
            'weights.*'          => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $assessment->update(['combination_method' => $data['combination_method']]);

        foreach ($data['weights'] ?? [] as $sourceRowId => $weight) {
            AssessmentSource::where('assessment_id', $assessment->id)
                ->whereKey((int) $sourceRowId)
                ->update(['weight' => ($weight === null || $weight === '') ? null : (float) $weight]);
        }

        return back()->with('success', 'Combination updated.');
    }

    public function destroy(Request $request, Assessment $assessment, AssessmentSource $source)
    {
        $this->authorize('update', $assessment);
        abort_unless((int) $source->assessment_id === (int) $assessment->id, 404);

        $source->delete();

        return back()->with('success', 'Source removed.');
    }

    /**
     * Assessments that already draw from this one, directly or transitively.
     * Adding any of them as a source would create a cycle, and a cycle would
     * make recalculateDependents() recurse forever.
     *
     * @return array<int,int>
     */
    private function wouldBeCircular(Assessment $assessment): array
    {
        $seen    = [];
        $pending = [(int) $assessment->id];

        while ($pending !== []) {
            $current = array_pop($pending);

            foreach (AssessmentSource::where('source_assessment_id', $current)->pluck('assessment_id') as $parentId) {
                $parentId = (int) $parentId;
                if (! in_array($parentId, $seen, true)) {
                    $seen[]    = $parentId;
                    $pending[] = $parentId;
                }
            }
        }

        return $seen;
    }
}
