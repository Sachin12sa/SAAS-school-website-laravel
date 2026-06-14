<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssignClassTeacherModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClassTeacherController extends Controller
{
    // ── List ─────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.assign_class_teacher.list', [
            'getRecord' => AssignClassTeacherModel::getRecord(),
        ]);
    }

    // ── Add form ──────────────────────────────────────────────────────
    public function add()
    {
        return view('tenant.sms.admin.assign_class_teacher.add', [
            'getClass'        => ClassModel::getClass(),
            'getTeacherClass' => User::where('user_type', 2)
                                     ->where('is_delete', 0)
                                     ->orderBy('name')
                                     ->get(),
            'assignedMap'     => $this->assignedTeacherMap(),
        ]);
    }

    /**
     * teacher_id => "Class X Section Y" for teachers already leading a class,
     * so the form can grey them out. Optionally excludes one group (the
     * assignment being edited) so its own teachers stay selectable.
     *
     * @return array<int,string>
     */
    private function assignedTeacherMap(?int $ignoreClassId = null, $ignoreSectionId = null): array
    {
        return AssignClassTeacherModel::with(['class', 'section'])
            ->where('is_delete', 0)
            ->when($ignoreClassId !== null, function ($q) use ($ignoreClassId, $ignoreSectionId) {
                $q->whereNot(function ($w) use ($ignoreClassId, $ignoreSectionId) {
                    $w->where('class_id', $ignoreClassId);
                    $ignoreSectionId ? $w->where('section_id', $ignoreSectionId) : $w->whereNull('section_id');
                });
            })
            ->get()
            ->mapWithKeys(function ($r) {
                $cls = $r->class->name ?? 'a class';
                $sec = $r->section->name ?? null;

                return [(int) $r->teacher_id => $cls.($sec ? ' '.$sec : ' (all sections)')];
            })
            ->toArray();
    }

    // ── Store ─────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $tid = tenant('id');
        $request->validate([
            'class_id'     => ['required', Rule::exists('classes',       'id')->where('tenant_id', $tid)],
            'section_id'   => ['nullable', Rule::exists('class_sections','id')->where('tenant_id', $tid)],
            'teacher_id'   => ['required', 'array', 'min:1'],
            'teacher_id.*' => [Rule::exists('users', 'id')->where('tenant_id', $tid)->where('user_type', 2)],
        ]);

        $sectionId  = $request->filled('section_id') ? (int) $request->section_id : null;
        $teacherIds = array_map('intval', $request->teacher_id);

        if ($conflict = $this->teacherUniquenessConflict($teacherIds, (int) $request->class_id, $sectionId)) {
            return back()->withInput()->with('error', $conflict);
        }

        // Remove existing assignments for this class+section first (clean replace)
        AssignClassTeacherModel::where('class_id', $request->class_id)
            ->where(function ($q) use ($sectionId) {
                $sectionId ? $q->where('section_id', $sectionId) : $q->whereNull('section_id');
            })
            ->where('is_delete', 0)
            ->update(['is_delete' => 1]);

        foreach ($request->teacher_id as $teacherId) {
            AssignClassTeacherModel::create([
                'tenant_id'  => tenant('id'),
                'class_id'   => $request->class_id,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'status'     => 0,
                'created_by' => Auth::id(),
                'is_delete'  => 0,
            ]);
        }

        return redirect(url('admin/assign_class_teacher/list'))
            ->with('success', 'Class teacher(s) assigned successfully.');
    }

    // ── Edit form ─────────────────────────────────────────────────────
    public function edit(int $id)
    {
        $getRecord = AssignClassTeacherModel::findOrFail($id);

        $assignedTeacherId = AssignClassTeacherModel::where('class_id', $getRecord->class_id)
            ->where('section_id', $getRecord->section_id)
            ->where('is_delete', 0)
            ->pluck('teacher_id')
            ->toArray();

        return view('tenant.sms.admin.assign_class_teacher.edit', [
            'getRecord'        => $getRecord,
            'getClass'         => ClassModel::getClass(),
            'getTeacherClass'  => User::where('user_type', 2)->where('is_delete', 0)->orderBy('name')->get(),
            'assignedTeacherId' => $assignedTeacherId,
            'assignedMap'      => $this->assignedTeacherMap((int) $getRecord->class_id, $getRecord->section_id),
        ]);
    }

    // ── Edit single (status toggle) ───────────────────────────────────
    public function editSingle(int $id)
    {
        $getRecord = AssignClassTeacherModel::findOrFail($id);

        return view('tenant.sms.admin.assign_class_teacher.edit_single', [
            'getRecord'       => $getRecord,
            'getClass'        => ClassModel::getClass(),
            'getTeacherClass' => User::where('user_type', 2)->where('is_delete', 0)->orderBy('name')->get(),
        ]);
    }

    // ── Update ────────────────────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $tid = tenant('id');
        $request->validate([
            'class_id'     => ['required', Rule::exists('classes',       'id')->where('tenant_id', $tid)],
            'section_id'   => ['nullable', Rule::exists('class_sections','id')->where('tenant_id', $tid)],
            'teacher_id'   => ['required', 'array', 'min:1'],
            'teacher_id.*' => [Rule::exists('users', 'id')->where('tenant_id', $tid)->where('user_type', 2)],
        ]);

        $sectionId  = $request->filled('section_id') ? (int) $request->section_id : null;
        $teacherIds = array_map('intval', $request->teacher_id);

        if ($conflict = $this->teacherUniquenessConflict($teacherIds, (int) $request->class_id, $sectionId)) {
            return back()->withInput()->with('error', $conflict);
        }

        // Soft-delete old assignments for this class+section
        AssignClassTeacherModel::where('class_id', $request->class_id)
            ->where(function ($q) use ($sectionId) {
                $sectionId ? $q->where('section_id', $sectionId) : $q->whereNull('section_id');
            })
            ->where('is_delete', 0)
            ->update(['is_delete' => 1]);

        // Re-create
        foreach ($request->teacher_id as $teacherId) {
            AssignClassTeacherModel::create([
                'tenant_id'  => tenant('id'),
                'class_id'   => $request->class_id,
                'section_id' => $sectionId,
                'teacher_id' => $teacherId,
                'status'     => $request->input('status', 0),
                'created_by' => Auth::id(),
                'is_delete'  => 0,
            ]);
        }

        return redirect(url('admin/assign_class_teacher/list'))
            ->with('success', 'Assignment updated successfully.');
    }

    /**
     * A teacher may be class teacher of only ONE class+section.
     * Returns an error naming any selected teacher already assigned to a
     * DIFFERENT class+section (the current group is excluded so re-saving
     * the same section is fine), else null.
     */
    private function teacherUniquenessConflict(array $teacherIds, int $classId, ?int $sectionId): ?string
    {
        $existing = AssignClassTeacherModel::with(['teacher', 'class', 'section'])
            ->where('is_delete', 0)
            ->whereIn('teacher_id', $teacherIds)
            ->whereNot(function ($q) use ($classId, $sectionId) {
                $q->where('class_id', $classId);
                $sectionId ? $q->where('section_id', $sectionId) : $q->whereNull('section_id');
            })
            ->get();

        if ($existing->isEmpty()) {
            return null;
        }

        $details = $existing->map(function ($row) {
            $t    = $row->teacher;
            $name = $t ? trim(($t->name ?? '').' '.($t->last_name ?? '')) : 'This teacher';
            $cls  = $row->class->name ?? 'another class';
            $sec  = $row->section->name ?? null;

            return $name.' is already class teacher of '.$cls.($sec ? ' '.$sec : ' (all sections)');
        })->unique()->implode('; ');

        return 'A teacher can only be class teacher of one class. '.$details.'. Remove that assignment first.';
    }

    // ── Delete (soft) ─────────────────────────────────────────────────
    public function delete(int $id)
    {
        AssignClassTeacherModel::where('id', $id)->update(['is_delete' => 1]);

        return redirect(url('admin/assign_class_teacher/list'))
            ->with('success', 'Assignment removed.');
    }

    // ── AJAX: sections by class ───────────────────────────────────────
    public function getSections(Request $request)
    {
        return response()->json(
            ClassSectionModel::where('class_id', $request->class_id)
                ->where('is_delete', 0)
                ->get(['id', 'name'])
        );
    }
}
