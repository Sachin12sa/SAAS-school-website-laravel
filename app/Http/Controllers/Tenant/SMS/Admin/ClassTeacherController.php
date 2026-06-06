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
        ]);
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

        $sectionId = $request->filled('section_id') ? $request->section_id : null;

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

        $sectionId = $request->filled('section_id') ? $request->section_id : null;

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
