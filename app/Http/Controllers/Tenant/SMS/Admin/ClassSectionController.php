<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClassSectionController extends Controller
{
    // ── List ──────────────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.class_section.index', [
            'getRecord' => ClassSectionModel::getRecord(),
            'getClass'  => ClassModel::allForDropdown(),
        ]);
    }

    // ── Create ────────────────────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.class_section.create', [
            'getClass' => ClassModel::allForDropdown(),
            'selectedClassId' => request('class_id'),
        ]);
    }

    // ── Store ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'name'     => ['required', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1'],  // nullable to match DB schema
        ]);

        $activeExists = ClassSectionModel::where('name', $request->name)
            ->where('class_id', $request->class_id)
            ->where('is_delete', 0)
            ->exists();

        if ($activeExists) {
            return back()->withInput()
                ->withErrors(['name' => 'A section with this name already exists in the selected class.']);
        }

        // Use updateOrCreate so a previously soft-deleted section is restored
        // instead of hitting the DB unique constraint and throwing a 500 error
        ClassSectionModel::withoutGlobalScope('tenant')
            ->updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'class_id'  => $request->class_id,
                    'name'      => trim($request->name),
                ],
                [
                    'capacity'   => $request->capacity ?: null,
                    'status'     => 0,
                    'is_delete'  => 0,
                    'created_by' => Auth::id(),
                ]
            );

        return redirect()->route('admin.sms.sections.index')
            ->with('success', 'Section "' . $request->name . '" added successfully.');
    }

    // ── Edit ──────────────────────────────────────────────────────────────────
    public function edit(int $id)
    {
        $section = ClassSectionModel::findOrFail($id);
        $getClass = ClassModel::allForDropdown();

        return view('tenant.sms.admin.class_section.edit', compact('section', 'getClass'));
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $section = ClassSectionModel::findOrFail($id);

        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'name'     => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status'   => ['required', 'in:0,1'],
        ]);

        // Check uniqueness within this class (excluding self)
        $exists = ClassSectionModel::where('name', $request->name)
            ->where('class_id', $request->class_id)
            ->where('is_delete', 0)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->withErrors(['name' => 'A section with this name already exists in the selected class.']);
        }

        $section->update([
            'class_id' => $request->class_id,
            'name'     => trim($request->name),
            'capacity' => $request->capacity,
            'status'   => $request->status,
        ]);

        return redirect()->route('admin.sms.sections.index')
            ->with('success', 'Section updated successfully.');
    }

    // ── Soft Delete ───────────────────────────────────────────────────────────
    public function destroy(int $id)
    {
        $section = ClassSectionModel::findOrFail($id);

        $studentCount = \App\Models\User::where('section_id', $id)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->count();

        if ($studentCount > 0) {
            return back()->with('error', 'Cannot delete: ' . $studentCount . ' student(s) are in this section.');
        }

        $section->update(['is_delete' => 1]);

        return redirect()->route('admin.sms.sections.index')
            ->with('success', 'Section deleted.');
    }
}
