<?php

namespace App\Http\Requests\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating or updating an assessment.
 *
 * Authorization is delegated to AssessmentPolicy rather than repeated here, so
 * the request, the service and any API path all consult one definition.
 */
class StoreAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assessment = $this->route('assessment');

        return $assessment instanceof Assessment
            ? $this->user()->can('update', $assessment)
            : $this->user()->can('create', Assessment::class);
    }

    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:150'],
            // The ENGINE. Still the source of truth for behaviour, and still
            // validated against code rather than against a table a school can
            // edit — a row naming an engine that does not exist would be an
            // assessment nothing could calculate.
            'type'                => ['required', Rule::in(array_column(AssessmentType::cases(), 'value'))],
            // Which configured row was chosen, so the screen can show the
            // school's own word for it. Optional: an assessment created
            // straight from the engine list is still valid.
            'assessment_type_id'  => ['nullable', 'integer',
                                        Rule::exists('assessment_types', 'id')->where('tenant_id', tenant('id'))],
            'code'                => ['nullable', 'string', 'max:40'],
            'description'         => ['nullable', 'string', 'max:2000'],
            'exam_term_id'        => ['nullable', 'integer'],
            'academic_session_id' => ['nullable', 'integer'],

            // Configuration — all optional; null means "engine default".
            'grading_system_id'      => ['nullable', 'integer'],
            'calculation_profile_id' => ['nullable', 'integer'],
            'pass_rule_id'           => ['nullable', 'integer'],
            'gpa_rule_id'            => ['nullable', 'integer'],
            'ranking_rule_id'        => ['nullable', 'integer'],
            'remark_rule_id'         => ['nullable', 'integer'],

            // V1's exam form carried both. The column existed in V2 but the
            // form never asked, so a school could not record why an assessment
            // exists or leave a note for whoever marks it.
            'description'            => ['nullable', 'string', 'max:2000'],

            // Optional assessment-wide mark scheme (V1 parity). When given, it
            // becomes every subject's default; each subject can still override.
            'default_theory_full'    => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'default_theory_pass'    => ['nullable', 'numeric', 'min:0', 'lte:default_theory_full'],
            'default_practical_full' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'default_practical_pass' => ['nullable', 'numeric', 'min:0', 'lte:default_practical_full'],

            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'result_date' => ['nullable', 'date'],

            // Scope — which classes sit it.
            'class_ids'   => ['nullable', 'array'],
            'class_ids.*' => ['integer'],

            // K-12 / Higher Education / Both / Choose classes. A convenience
            // over the class list, not a separate concept.
            'scope_mode'  => ['nullable', 'in:k12,higher_ed,both,custom'],

            // Combined weightages, built on this form as V1 did.
            'sources'                   => ['nullable', 'array'],
            'sources.*.assessment_id'   => ['nullable', 'integer'],
            'sources.*.weight'          => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'Give the assessment a name, e.g. "First Terminal 2082".',
            'type.required'         => 'Choose what kind of assessment this is.',
            'end_date.after_or_equal' => 'The end date cannot be before the start date.',
        ];
    }
}
