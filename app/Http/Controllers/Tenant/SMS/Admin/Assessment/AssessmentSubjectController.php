<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Subject;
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
            // Must be one of THIS school's active subjects — not any integer.
            'subject_id'   => ['required', 'integer', Rule::exists('subjects', 'id')
                                    ->where('tenant_id', tenant('id'))
                                    ->where('is_delete', 0)],
            // Nullable now: when it is left blank the subject's own mark scheme
            // supplies it. Asking a school to retype marks the system already
            // holds is how the two drift apart.
            'full_marks'   => ['nullable', 'numeric', 'min:1', 'max:9999'],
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

        // The school already described this subject once — theory/practical
        // full and pass marks, credit hours, and whether it counts toward the
        // result. Inherit all of it; anything typed on the form wins.
        $data = $this->inheritFromSubject($data, $assessment);

        DB::transaction(function () use ($assessment, $data) {
            $subject = AssessmentSubject::create([
                'assessment_id' => $assessment->id,
                'subject_id'    => $data['subject_id'],
                'full_marks'    => $data['full_marks'],
                'pass_marks'    => $data['pass_marks'] ?? null,
                'credit_hours'  => $data['credit_hours'] ?? null,
                'is_optional'   => (bool) ($data['is_optional'] ?? false),
                // A subject the school marked "do not calculate in result" is
                // recorded but excluded from totals, GPA and rank — the same
                // meaning it already has everywhere else in the system.
                'counts_toward_total' => $data['counts_toward_total'] ?? true,
                'counts_toward_gpa'   => $data['counts_toward_total'] ?? true,
                'counts_toward_rank'  => $data['counts_toward_total'] ?? true,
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

    /**
     * Fill anything the form left blank from the subject's own setup.
     *
     * The Subject master already carries theory/practical full and pass marks,
     * credit hours and the "calculate marks in result" flag. Re-typing them per
     * assessment is not just tedious, it is how a school ends up with Maths out
     * of 100 in one exam and 75 in the next by accident.
     *
     * Explicit input always wins — this fills gaps, it never overrides.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function inheritFromSubject(array $data, ?Assessment $assessment = null): array
    {
        $subject = Subject::find($data['subject_id']);

        // The assessment's own default scheme comes FIRST, before the subject
        // master — matching V1. "This term's unit test is out of 25" has to
        // override "Maths is normally out of 100", or a uniform assessment
        // means overriding every subject one at a time.
        $scheme = $assessment?->defaultMarkScheme();
        if ($scheme !== null) {
            $anyTyped = false;
            foreach (['theory_full', 'practical_full', 'full_marks'] as $field) {
                if (isset($data[$field]) && $data[$field] !== '' && $data[$field] !== null) {
                    $anyTyped = true;
                }
            }

            // Wholesale, not field by field: a scheme of "theory 25" must not
            // inherit the subject master's practical and total 50. Anything
            // typed on the form still wins over the whole scheme.
            if (! $anyTyped) {
                $data['theory_full']    = $scheme['theory_full'];
                $data['theory_pass']    = $scheme['theory_pass'];
                $data['practical_full'] = $scheme['practical_full'];
                $data['practical_pass'] = $scheme['practical_pass'];
                $data['full_marks']     = ($scheme['theory_full'] ?? 0) + ($scheme['practical_full'] ?? 0);
                $data['pass_marks']     = (($scheme['theory_pass'] ?? 0) + ($scheme['practical_pass'] ?? 0)) ?: null;

                return $data;
            }
        }

        if (! $subject) {
            $data['full_marks'] = $data['full_marks'] ?? 100;

            return $data;
        }

        $blank = fn (string $key) => ! isset($data[$key]) || $data[$key] === '' || $data[$key] === null;

        foreach ([
            'theory_full'    => 'theory_full_marks',
            'theory_pass'    => 'theory_pass_marks',
            'practical_full' => 'practical_full_marks',
            'practical_pass' => 'practical_pass_marks',
        ] as $field => $column) {
            if ($blank($field) && $subject->{$column} !== null && (float) $subject->{$column} > 0) {
                $data[$field] = (float) $subject->{$column};
            }
        }

        if ($blank('credit_hours')) {
            $credits = (float) ($subject->theory_credit_hour ?? 0) + (float) ($subject->practical_credit_hour ?? 0);
            $data['credit_hours'] = $credits > 0 ? $credits : ($subject->credit_hour ?: null);
        }

        // The subject total is the sum of its parts when the parts are known.
        // Falling back to a flat 100 is a guess, and a guess that silently
        // disagrees with the subject's own setup is worse than an empty field.
        if ($blank('full_marks')) {
            $sum = (float) ($data['theory_full'] ?? 0) + (float) ($data['practical_full'] ?? 0);
            $data['full_marks'] = $sum > 0 ? $sum : 100;
        }

        if ($blank('pass_marks')) {
            $sum = (float) ($data['theory_pass'] ?? 0) + (float) ($data['practical_pass'] ?? 0);
            $data['pass_marks'] = $sum > 0 ? $sum : null;
        }

        // `calculate_marks = No` on the subject means "record it, do not count
        // it" — carry that through rather than making the school say it twice.
        $data['counts_toward_total'] = ! isset($subject->calculate_marks)
            || (bool) $subject->calculate_marks;

        return $data;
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
