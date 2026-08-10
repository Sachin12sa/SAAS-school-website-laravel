<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * The marks grid — the one screen a teacher uses.
 *
 * Its shape follows the data: a subject with components gets one column per
 * component, a subject without gets a single column. No configuration flags,
 * no "show practical?" toggle — if there is no practical row there is no
 * practical column.
 *
 * All writing goes through EntryService, so the maximum-marks guard, the
 * absent-is-not-zero invariant and the entry lock apply identically here, in a
 * future import and in any API.
 */
class AssessmentEntryController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private EntryService $entries) {}

    public function index(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $subjects = $assessment->subjects()->with('components')->get();
        if ($subjects->isEmpty()) {
            return redirect()
                ->route('admin.assessment.show', $assessment->id)
                ->with('error', 'Add at least one subject before entering marks.');
        }

        $subject = $request->filled('subject')
            ? $subjects->firstWhere('id', (int) $request->integer('subject'))
            : $subjects->first();

        abort_if($subject === null, 404);

        $students = $this->students($assessment);

        // Existing values keyed [student][component-or-0] so the blade can read
        // a cell without another query per row.
        $existing = AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->keyBy(fn ($r) => (int) ($r->assessment_component_id ?? 0)));

        return view('tenant.sms.admin.assessment.entry', [
            'header_title' => 'Marks Entry — '.$assessment->name,
            'assessment'   => $assessment,
            'subjects'     => $subjects,
            'subject'      => $subject,
            'components'   => $subject->components,
            'students'     => $students,
            'existing'     => $existing,
            'statuses'     => EntryStatus::options(),
            'locked'       => $assessment->isLockedForEntry(),
            'canEnter'     => $request->user()->can('enterMarks', $assessment),
            'progress'     => $this->entries->progress($assessment, $subject->id),
        ]);
    }

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('enterMarks', $assessment);

        $data = $request->validate([
            'subject_id'             => ['required', 'integer'],
            'rows'                   => ['required', 'array'],
            'rows.*.status'          => ['nullable', 'string'],
            'rows.*.override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        // Read the rows from the raw input, NOT from the validated set: the mark
        // cells are named dynamically (c{componentId}) so no rule can cover
        // them, and validate() returns only the keys it validated — taking rows
        // from $data would silently drop every mark on the page.
        $rows = $request->input('rows', []);

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)
            ->findOrFail($data['subject_id']);

        $components = $subject->components;
        $saved = 0;
        $errors = [];

        foreach ($rows as $studentId => $row) {
            $studentId = (int) $studentId;

            // One target per component, or the subject itself when it has none.
            $targets = $components->isEmpty()
                ? [0 => $subject]
                : $components->keyBy('id')->all();

            foreach ($targets as $componentId => $target) {
                $key   = $components->isEmpty() ? 'value' : 'c'.$componentId;
                $value = $row[$key] ?? null;

                $status = ($row['status'] ?? '') !== ''
                    ? EntryStatus::from($row['status'])
                    : (($value === null || $value === '') ? EntryStatus::NotEntered : EntryStatus::Entered);

                try {
                    $this->entries->record(
                        $target,
                        $studentId,
                        $status->expectsValue() ? (float) $value : null,
                        $status,
                        $request->user(),
                        $row['override_reason'] ?? null,
                    );
                    $saved++;
                } catch (\App\Services\Assessment\EntryException $e) {
                    $errors[$studentId] = $e->getMessage();
                }
            }
        }

        // A bad cell must not discard the rest of the class's marks.
        return back()->with(
            $errors === [] ? 'success' : 'error',
            $errors === []
                ? "Saved {$saved} mark(s)."
                : "Saved {$saved} mark(s). ".count($errors).' row(s) had a problem: '.implode(' | ', array_slice($errors, 0, 3))
        );
    }

    /**
     * Students sitting this assessment, from its scope rows. A scope with no
     * section covers the whole class.
     */
    private function students(Assessment $assessment)
    {
        $scopes = $assessment->scopes;
        if ($scopes->isEmpty()) {
            return collect();
        }

        return User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where(function ($q) use ($scopes) {
                foreach ($scopes as $scope) {
                    $q->orWhere(function ($inner) use ($scope) {
                        $inner->where('class_id', $scope->class_id);
                        if ($scope->section_id) {
                            $inner->where('section_id', $scope->section_id);
                        }
                    });
                }
            })
            ->orderBy('roll_number')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'roll_number', 'admission_number']);
    }
}
