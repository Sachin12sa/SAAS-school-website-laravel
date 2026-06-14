<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssignSubjectController extends Controller
{
    public function index()
    {
        $records = ClassSubjectModel::select(
                'class_subjects.class_id',
                'class_subjects.section_id',
                DB::raw('MIN(class_subjects.id) as id'),
                DB::raw('COUNT(class_subjects.id) as subject_count'),
                DB::raw('GROUP_CONCAT(subjects.name ORDER BY subjects.name SEPARATOR "||") as subject_names'),
                'classes.name as class_name',
                'class_sections.name as section_name'
            )
            ->join('classes', 'classes.id', '=', 'class_subjects.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subjects.section_id')
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->where('class_subjects.is_delete', 0)
            ->when(request('class_id'), fn ($q) => $q->where('class_subjects.class_id', request('class_id')))
            ->when(request('section_id'), fn ($q) => $q->where('class_subjects.section_id', request('section_id')))
            ->when(request('subject_name'), fn ($q) => $q->where('subjects.name', 'like', '%' . request('subject_name') . '%'))
            ->groupBy('class_subjects.class_id', 'class_subjects.section_id', 'classes.name', 'class_sections.name')
            ->orderBy('classes.name')
            ->orderBy('class_sections.name')
            ->paginate(10);

        // HE: programs with their levels + subject counts
        $heEnabled = tenant()->hasFeature('higher_education');
        $hePrograms = collect();
        if ($heEnabled) {
            $hePrograms = Program::where('is_delete', 0)
                ->with(['levels' => fn ($q) => $q->orderBy('level_number')])
                ->orderBy('name')
                ->get()
                ->map(function ($prog) {
                    $prog->levels->each(function ($level) {
                        $level->subject_count = Subject::where('program_level_id', $level->id)
                            ->where('is_delete', 0)->count();
                    });
                    return $prog;
                });
        }

        return view('tenant.sms.admin.assign_subject.list', [
            'getRecord'  => $records,
            'getClass'   => ClassModel::getClass(),
            'hePrograms' => $hePrograms,
            'heEnabled'  => $heEnabled,
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.assign_subject.add', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;

        if ($conflict = $this->sectionScopeConflict((int) $data['class_id'], $sectionId)) {
            return back()->withInput()->with('error', $conflict);
        }

        $this->syncSubjects($data['class_id'], $sectionId, $data['subject_id'], (int) $data['status']);

        return redirect()->route('admin.assign-subjects.index')
            ->with('success', 'Subjects assigned successfully.');
    }

    public function edit(int $id)
    {
        $assignment = ClassSubjectModel::findOrFail($id);
        $selected = ClassSubjectModel::where('class_id', $assignment->class_id)
            ->where('section_id', $assignment->section_id)
            ->where('is_delete', 0)
            ->pluck('subject_id')
            ->all();

        return view('tenant.sms.admin.assign_subject.edit', $this->formData([
            'assignment' => $assignment,
            'selectedSubjectIds' => $selected,
            'sections' => ClassSectionModel::getSectionsByClass((int) $assignment->class_id),
        ]));
    }

    public function update(Request $request, int $id)
    {
        $assignment = ClassSubjectModel::findOrFail($id);
        $data = $this->validated($request);
        $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;

        $conflict = $this->sectionScopeConflict((int) $data['class_id'], $sectionId, [
            'class_id'   => (int) $assignment->class_id,
            'section_id' => $assignment->section_id !== null ? (int) $assignment->section_id : null,
        ]);
        if ($conflict) {
            return back()->withInput()->with('error', $conflict);
        }

        if ((int) $assignment->class_id !== (int) $data['class_id'] || (string) $assignment->section_id !== (string) ($data['section_id'] ?? null)) {
            ClassSubjectModel::where('class_id', $assignment->class_id)
                ->where('section_id', $assignment->section_id)
                ->where('is_delete', 0)
                ->update(['is_delete' => 1]);
        }

        $this->syncSubjects($data['class_id'], $data['section_id'] ?? null, $data['subject_id'], (int) $data['status']);

        return redirect()->route('admin.assign-subjects.index')
            ->with('success', 'Subject assignment updated successfully.');
    }

    public function destroy(int $id)
    {
        $assignment = ClassSubjectModel::findOrFail($id);

        ClassSubjectModel::where('class_id', $assignment->class_id)
            ->where('section_id', $assignment->section_id)
            ->where('is_delete', 0)
            ->update(['is_delete' => 1]);

        return redirect()->route('admin.assign-subjects.index')
            ->with('success', 'Subject assignment removed.');
    }

    public function sections(Request $request)
    {
        return response()->json(ClassSectionModel::getSectionsByClass((int) $request->class_id));
    }

    /**
     * Tell the create form which scope a class already uses, so the UI can
     * lock the Section field before the user hits the backend guard.
     * scope: 'general' (all-sections set exists) | 'section' (per-section) | 'none'.
     */
    public function classScope(Request $request)
    {
        $classId = (int) $request->class_id;
        $base = ClassSubjectModel::where('class_id', $classId)->where('is_delete', 0);

        $hasGeneral = (clone $base)->whereNull('section_id')->exists();
        $hasSection = (clone $base)->whereNotNull('section_id')->exists();

        return response()->json([
            'scope' => $hasGeneral ? 'general' : ($hasSection ? 'section' : 'none'),
        ]);
    }

    /** AJAX: return levels for a program (for the HE manage form dropdowns) */
    public function heLevels(Request $request)
    {
        $levels = ProgramLevel::forProgram((int) $request->program_id);
        return response()->json($levels);
    }

    /** GET: show the HE manage form — select program+level then see subjects */
    public function heManage(Request $request)
    {
        $heEnabled = tenant()->hasFeature('higher_education');
        if (!$heEnabled) abort(403);

        $programs = Program::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $levels   = $request->filled('program_id')
            ? ProgramLevel::forProgram((int) $request->program_id)
            : collect();

        $assigned    = collect();
        $unassigned  = collect();
        $otherLevels = collect();

        if ($request->filled('program_id') && $request->filled('level_id')) {
            $levelId   = (int) $request->level_id;
            $programId = (int) $request->program_id;

            $assigned = Subject::where('program_id', $programId)
                ->where('program_level_id', $levelId)
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get();

            $unassigned = Subject::where('program_id', $programId)
                ->whereNull('program_level_id')
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get();

            $otherLevels = Subject::where('program_id', $programId)
                ->whereNotNull('program_level_id')
                ->where('program_level_id', '!=', $levelId)
                ->where('is_delete', 0)
                ->with('programLevel')
                ->orderBy('name')
                ->get();
        }

        $currentLevel = $request->filled('level_id')
            ? ProgramLevel::find((int) $request->level_id)
            : null;

        return view('tenant.sms.admin.assign_subject.he_manage', compact(
            'programs', 'levels', 'assigned', 'unassigned', 'otherLevels',
            'currentLevel', 'heEnabled'
        ));
    }

    /** POST: save HE subject assignments for a level */
    public function heSave(Request $request)
    {
        $heEnabled = tenant()->hasFeature('higher_education');
        if (!$heEnabled) abort(403);

        $request->validate([
            'program_id'    => ['required', 'integer', 'exists:programs,id'],
            'level_id'      => ['required', 'integer', 'exists:program_levels,id'],
            'subject_ids'   => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
        ]);

        $programId   = (int) $request->program_id;
        $levelId     = (int) $request->level_id;
        $selectedIds = array_map('intval', $request->input('subject_ids', []));

        // Clear previously assigned subjects for this level that are NOT in the new selection
        Subject::where('program_id', $programId)
            ->where('program_level_id', $levelId)
            ->whereNotIn('id', $selectedIds)
            ->where('is_delete', 0)
            ->update(['program_level_id' => null]);

        // Assign selected subjects to this level
        if (!empty($selectedIds)) {
            Subject::whereIn('id', $selectedIds)
                ->where('program_id', $programId)
                ->where('is_delete', 0)
                ->update(['program_level_id' => $levelId]);
        }

        return redirect()
            ->route('admin.assign-subjects.he-manage', [
                'program_id' => $programId,
                'level_id'   => $levelId,
            ])
            ->with('success', 'Subjects assigned to level successfully.');
    }

    private function formData(array $extra = []): array
    {
        return array_merge([
            'getClass'   => ClassModel::getClass(),
            // Only Active (status=0), non-deleted K-12 subjects (program_id IS NULL)
            'getSubject' => Subject::active()->whereNull('program_id')->orderBy('name')->get(),
            'heEnabled'  => tenant()->hasFeature('higher_education'),
            'sections'          => collect(),
            'assignment'        => null,
            'selectedSubjectIds' => [],
        ], $extra);
    }

    private function validated(Request $request): array
    {
        $tid = tenant('id');
        return $request->validate([
            'class_id'     => ['required', 'integer', Rule::exists('classes',        'id')->where('tenant_id', $tid)],
            'section_id'   => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', $tid)],
            'subject_id'   => ['required', 'array', 'min:1'],
            'subject_id.*' => ['integer',            Rule::exists('subjects',        'id')->where('tenant_id', $tid)],
            'status'       => ['required', 'in:0,1'],
        ]);
    }

    /**
     * Enforce: a class's subjects are scoped EITHER to "all sections"
     * (section_id = null) OR to specific sections — never both at once.
     * Returns an error message when the requested scope conflicts, else null.
     *
     * @param  array{class_id:int,section_id:?int}|null  $ignore  group being edited
     */
    private function sectionScopeConflict(int $classId, ?int $sectionId, ?array $ignore = null): ?string
    {
        $base = ClassSubjectModel::where('class_id', $classId)->where('is_delete', 0);

        // When editing, exclude the assignment's own current group from the check.
        if ($ignore && (int) $ignore['class_id'] === $classId) {
            if (is_null($ignore['section_id'])) {
                $base->whereNotNull('section_id');
            } else {
                $base->where(function ($w) use ($ignore) {
                    $w->whereNull('section_id')->orWhere('section_id', '!=', (int) $ignore['section_id']);
                });
            }
        }

        $hasGeneral = (clone $base)->whereNull('section_id')->exists();
        $hasSection = (clone $base)->whereNotNull('section_id')->exists();

        if (is_null($sectionId) && $hasSection) {
            return 'This class already has subjects assigned to specific section(s). '
                .'Remove those first, or keep assigning per section instead of “all sections”.';
        }

        if (! is_null($sectionId) && $hasGeneral) {
            return 'This class already has an “all sections” subject assignment that covers every section. '
                .'Edit or remove that assignment before assigning subjects to a single section.';
        }

        return null;
    }

    private function syncSubjects(int $classId, ?int $sectionId, array $subjectIds, int $status): void
    {
        $subjectIds = array_values(array_unique(array_map('intval', $subjectIds)));

        ClassSubjectModel::where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->whereNotIn('subject_id', $subjectIds)
            ->where('is_delete', 0)
            ->update(['is_delete' => 1]);

        foreach ($subjectIds as $subjectId) {
            ClassSubjectModel::updateOrCreate(
                [
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'subject_id' => $subjectId,
                ],
                [
                    'status' => $status,
                    'is_delete' => 0,
                    'created_by' => Auth::id(),
                ]
            );
        }
    }
}
