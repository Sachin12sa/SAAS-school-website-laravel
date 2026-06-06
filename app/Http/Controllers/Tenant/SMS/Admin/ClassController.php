<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    // ── List ──────────────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.class.index', [
            'getRecord' => ClassModel::getRecord(),
        ]);
    }

    // ── Create ────────────────────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.class.create');
    }

    // ── Store ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('classes', 'name')
                    ->where('tenant_id', tenant('id'))
                    ->where('is_delete', 0),
            ],
            'status' => ['required', 'in:0,1'],
            'sections' => ['nullable', 'array'],
            'sections.*.name' => ['nullable', 'string', 'max:50', 'distinct:ignore_case'],
            'sections.*.capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($data) {
            $class = ClassModel::create([
                'name'       => trim($data['name']),
                'status'     => $data['status'],
                'is_delete'  => 0,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['sections'] ?? [] as $section) {
                if (blank($section['name'] ?? null)) {
                    continue;
                }

                ClassSectionModel::create([
                    'class_id'   => $class->id,
                    'name'       => trim($section['name']),
                    'capacity'   => $section['capacity'] ?? null,
                    'status'     => 0,
                    'is_delete'  => 0,
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.sms.classes.index')
            ->with('success', 'Class "' . $request->name . '" created successfully.');
    }

    // ── Edit ──────────────────────────────────────────────────────────────────
    public function edit(int $id)
    {
        $class    = ClassModel::findOrFail($id);
        $sections = ClassSectionModel::where('class_id', $id)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get();

        return view('tenant.sms.admin.class.edit', compact('class', 'sections'));
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $class = ClassModel::findOrFail($id);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('classes', 'name')
                    ->ignore($id)
                    ->where('tenant_id', tenant('id'))
                    ->where('is_delete', 0),
            ],
            'status' => ['required', 'in:0,1'],
        ]);

        $class->update([
            'name'   => trim($request->name),
            'status' => $request->status,
        ]);

        return redirect()->route('admin.sms.classes.index')
            ->with('success', 'Class updated successfully.');
    }

    // ── Soft Delete ───────────────────────────────────────────────────────────
    public function destroy(int $id)
    {
        $class = ClassModel::findOrFail($id);

        // Check for students assigned to this class
        $studentCount = \App\Models\User::where('class_id', $id)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->count();

        if ($studentCount > 0) {
            return back()->with('error', 'Cannot delete: ' . $studentCount . ' student(s) are assigned to this class.');
        }

        // Cascade soft-delete to sections (DB FK only cascades on hard-delete)
        ClassSectionModel::where('class_id', $id)->update(['is_delete' => 1]);

        $class->update(['is_delete' => 1]);

        return redirect()->route('admin.sms.classes.index')
            ->with('success', 'Class and its sections deleted.');
    }
}
