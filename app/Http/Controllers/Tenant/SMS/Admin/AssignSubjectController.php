<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\Subject;
use Illuminate\Http\Request;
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

        return view('tenant.sms.admin.assign_subject.list', [
            'getRecord' => $records,
            'getClass' => ClassModel::getClass(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.assign_subject.add', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->syncSubjects($data['class_id'], $data['section_id'] ?? null, $data['subject_id'], (int) $data['status']);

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

    private function formData(array $extra = []): array
    {
        return array_merge([
            'getClass' => ClassModel::getClass(),
            'getSubject' => Subject::getSubject(),
            'sections' => collect(),
            'assignment' => null,
            'selectedSubjectIds' => [],
        ], $extra);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:class_sections,id'],
            'subject_id' => ['required', 'array', 'min:1'],
            'subject_id.*' => ['integer', 'exists:subjects,id'],
            'status' => ['required', 'in:0,1'],
        ]);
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
