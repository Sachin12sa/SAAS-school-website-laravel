<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentTypeSetting;
use App\Services\Assessment\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The assessment types a school offers, in its own words.
 *
 * Renaming, hiding and reordering are things a school is qualified to decide;
 * how a type behaves is not. So every row names the ENGINE it runs on, and a
 * school inventing "Monthly Test" picks an existing engine rather than
 * inventing one — which is why the form asks "behaves like" rather than
 * offering a blank slate.
 */
class AssessmentTypeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('manageConfiguration', Assessment::class);

        return view('tenant.sms.admin.assessment.types', [
            'header_title' => 'Assessment Types',
            'types'        => AssessmentTypeSetting::ordered()->get(),
            'engines'      => AssessmentType::options(),
            // Types actually in use cannot be hidden without consequence, so
            // the screen says which they are rather than letting a school find
            // out by breaking a dropdown they still need.
            'inUse'        => Assessment::active()
                                ->whereNotNull('assessment_type_id')
                                ->select('assessment_type_id')
                                ->groupBy('assessment_type_id')
                                ->pluck('assessment_type_id')
                                ->all(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('manageConfiguration', Assessment::class);

        $data = $request->validate([
            'label'       => ['required', 'string', 'max:80',
                                Rule::unique('assessment_types', 'label')->where('tenant_id', tenant('id'))],
            // Behaviour lives in code, so a new type must say which code path
            // it uses. There is no option to invent one.
            'handler'     => ['required', Rule::in(array_column(AssessmentType::cases(), 'value'))],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], ['handler' => 'behaviour']);

        $type = AssessmentTypeSetting::create($data + [
            'is_system'  => false,
            'sort_order' => (int) AssessmentTypeSetting::max('sort_order') + 10,
        ]);

        $this->audit->record(
            action: 'config_change', actor: $request->user(),
            after: ['assessment_type_added' => $type->label, 'handler' => $type->handler],
            entityType: 'assessment_type', entityId: $type->id,
        );

        return back()->with('success', 'Type added. It will appear when creating an assessment.');
    }

    public function update(Request $request, AssessmentTypeSetting $type)
    {
        $this->authorize('manageConfiguration', Assessment::class);

        $data = $request->validate([
            'label'       => ['required', 'string', 'max:80',
                                Rule::unique('assessment_types', 'label')
                                    ->where('tenant_id', tenant('id'))->ignore($type->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        // handler is deliberately NOT editable. Changing which engine an
        // existing type runs on would silently change how every assessment
        // already created under it is calculated.
        $type->update([
            'label'       => $data['label'],
            'description' => $data['description'] ?? null,
            'is_active'   => (bool) ($data['is_active'] ?? false),
            'sort_order'  => $data['sort_order'] ?? $type->sort_order,
        ]);

        return back()->with('success', 'Type updated.');
    }

    public function destroy(Request $request, AssessmentTypeSetting $type)
    {
        $this->authorize('manageConfiguration', Assessment::class);

        // A built-in cannot be deleted, only hidden: deleting the row an old
        // assessment points at is how a label goes missing from three years of
        // history.
        if ($type->is_system) {
            return back()->with('error',
                'A built-in type cannot be deleted. Switch it off instead — past assessments keep their label.');
        }

        if (Assessment::active()->where('assessment_type_id', $type->id)->exists()) {
            return back()->with('error',
                'That type is in use by an assessment. Switch it off instead, so the existing ones keep their label.');
        }

        $type->delete();

        return back()->with('success', 'Type removed.');
    }
}
