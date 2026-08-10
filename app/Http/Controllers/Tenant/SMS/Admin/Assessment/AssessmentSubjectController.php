<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Services\Assessment\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Subject allocation for an assessment.
 *
 * Setup is only editable while the assessment is still open — the `update`
 * ability folds that in, so once a reviewer has verified the results nobody can
 * change a mark scheme underneath entries that were already signed off.
 */
class AssessmentSubjectController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AuditService $audit) {}

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('update', $assessment);

        $data = $request->validate([
            'subject_id'   => ['required', 'integer'],
            'full_marks'   => ['required', 'numeric', 'min:1', 'max:9999'],
            // Nullable on purpose: Pass/Fail is optional, so a school that only
            // records marks must never be forced to invent a threshold.
            'pass_marks'   => ['nullable', 'numeric', 'min:0', 'lte:full_marks'],
            'credit_hours' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'is_optional'  => ['nullable', 'boolean'],

            // Optional theory/practical split created alongside the subject.
            'theory_full'    => ['nullable', 'numeric', 'min:0'],
            'theory_pass'    => ['nullable', 'numeric', 'min:0'],
            'practical_full' => ['nullable', 'numeric', 'min:0'],
            'practical_pass' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $data['subject_id'])->exists()) {
            return back()->with('error', 'That subject is already on this assessment.');
        }

        DB::transaction(function () use ($assessment, $data) {
            $subject = AssessmentSubject::create([
                'assessment_id' => $assessment->id,
                'subject_id'    => $data['subject_id'],
                'full_marks'    => $data['full_marks'],
                'pass_marks'    => $data['pass_marks'] ?? null,
                'credit_hours'  => $data['credit_hours'] ?? null,
                'is_optional'   => (bool) ($data['is_optional'] ?? false),
                'sort_order'    => (int) AssessmentSubject::where('assessment_id', $assessment->id)->max('sort_order') + 1,
            ]);

            // Components are optional. A subject with no practical simply gets
            // no practical row, and the entry grid then shows no practical column.
            $this->addComponent($subject->id, 'Theory', 'theory', $data['theory_full'] ?? null, $data['theory_pass'] ?? null, 1);
            $this->addComponent($subject->id, 'Practical', 'practical', $data['practical_full'] ?? null, $data['practical_pass'] ?? null, 2);
        });

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            after: ['added_subject' => $data['subject_id']],
            entityType: 'assessment_subject',
        );

        return back()->with('success', 'Subject added.');
    }

    public function destroy(Request $request, Assessment $assessment, AssessmentSubject $subject)
    {
        $this->authorize('update', $assessment);

        abort_unless((int) $subject->assessment_id === (int) $assessment->id, 404);

        DB::transaction(function () use ($subject) {
            AssessmentComponent::where('assessment_subject_id', $subject->id)->delete();
            $subject->delete();
        });

        $this->audit->record(
            action: 'config_change', assessment: $assessment, actor: $request->user(),
            before: ['removed_subject' => $subject->subject_id],
            entityType: 'assessment_subject',
        );

        return back()->with('success', 'Subject removed.');
    }

    /** Add a single component to an existing subject. */
    public function storeComponent(Request $request, Assessment $assessment, AssessmentSubject $subject)
    {
        $this->authorize('update', $assessment);
        abort_unless((int) $subject->assessment_id === (int) $assessment->id, 404);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:60'],
            'component_type' => ['required', Rule::in(array_keys(AssessmentComponent::TYPES))],
            'full_marks'     => ['required', 'numeric', 'min:0'],
            'pass_marks'     => ['nullable', 'numeric', 'min:0', 'lte:full_marks'],
        ]);

        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id,
            'name'                  => $data['name'],
            'component_type'        => $data['component_type'],
            'full_marks'            => $data['full_marks'],
            'pass_marks'            => $data['pass_marks'] ?? null,
            'sort_order'            => (int) AssessmentComponent::where('assessment_subject_id', $subject->id)->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Component added.');
    }

    private function addComponent(
        int $subjectId, string $name, string $type, mixed $full, mixed $pass, int $order
    ): void {
        if ($full === null || $full === '' || (float) $full <= 0) {
            return;
        }

        AssessmentComponent::create([
            'assessment_subject_id' => $subjectId,
            'name'                  => $name,
            'component_type'        => $type,
            'full_marks'            => (float) $full,
            'pass_marks'            => ($pass === null || $pass === '') ? null : (float) $pass,
            'sort_order'            => $order,
        ]);
    }
}
