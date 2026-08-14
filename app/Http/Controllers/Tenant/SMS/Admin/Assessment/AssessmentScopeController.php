<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Which classes (and optionally which sections) an assessment covers.
 *
 * Scope was settable only on the create form, which meant an assessment created
 * without a class was permanently broken: it had no students, could never
 * produce a result, and the detail screen showed "Classes 0" with no way to fix
 * it short of deleting and starting again.
 *
 * Scope changes who is assessed, so it is `update`-gated like the rest of setup
 * and therefore locked once results are verified — moving a class in after a
 * reviewer signed off would silently add unmarked students to a signed result.
 */
class AssessmentScopeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private AuditService $audit,
        private SubjectSyncService $subjects,
    ) {}

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $data = $request->validate([
            // This school's own classes and sections only.
            'class_id'   => ['required', 'integer', Rule::exists('classes', 'id')
                                ->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'section_id' => ['nullable', 'integer', Rule::exists('class_sections', 'id')
                                ->where('tenant_id', tenant('id'))->where('is_delete', 0)],
        ]);

        $sectionId = $data['section_id'] ?? null;

        $exists = AssessmentScope::where('assessment_id', $assessment->id)
            ->where('class_id', $data['class_id'])
            ->where(fn ($q) => $sectionId === null
                ? $q->whereNull('section_id')
                : $q->where('section_id', $sectionId))
            ->exists();

        if ($exists) {
            return back()->with('error', 'That class is already on this assessment.');
        }

        // A whole-class scope already covers every section of it. Adding a
        // section on top would double-count those students in the roster.
        $wholeClass = AssessmentScope::where('assessment_id', $assessment->id)
            ->where('class_id', $data['class_id'])
            ->whereNull('section_id')
            ->exists();

        if ($wholeClass && $sectionId !== null) {
            return back()->with('error',
                'The whole class is already included, which covers every section of it.');
        }

        AssessmentScope::create([
            'assessment_id' => $assessment->id,
            'class_id'      => $data['class_id'],
            'section_id'    => $sectionId,
        ]);

        // A class arrives with the subjects it studies. Adding a class and then
        // discovering the exam has no papers for it is the single most common
        // way an assessment ends up with nothing to enter marks against.
        $assessment->load('scopes');
        $synced = $this->subjects->sync($assessment);

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            after: ['added_class' => $data['class_id'], 'section' => $sectionId],
            entityType: 'assessment_scope',
        );

        return back()->with('success', $synced['added'] > 0
            ? sprintf(
                'Class added with %d subject(s), taken from what it studies. Students are picked up automatically.',
                $synced['added']
            )
            : 'Class added, but it has no subjects assigned yet — set them under Academics → Class Subjects.');
    }

    public function destroy(Request $request, Assessment $assessment, AssessmentScope $scope)
    {
        $this->authorize('update', $assessment);

        abort_unless((int) $scope->assessment_id === (int) $assessment->id, 404);

        $scope->delete();

        // Its papers go with it — leaving them behind would show a teacher a
        // subject grid for a class that is no longer sitting the exam. Anything
        // with marks already entered is kept and reported instead: deleting
        // entered marks to tidy a subject list is never the right trade.
        $assessment->load('scopes');
        $pruned = $this->subjects->prune($assessment);

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            before: ['removed_class' => $scope->class_id, 'section' => $scope->section_id],
            after: ['subjects_removed' => $pruned['removed']],
            entityType: 'assessment_scope',
        );

        return back()
            ->with('success', sprintf(
                'Class removed, along with %d of its subject(s).',
                $pruned['removed']
            ))
            ->with('warning', $pruned['kept'] ? implode(' ', $pruned['kept']) : null);
    }
}
