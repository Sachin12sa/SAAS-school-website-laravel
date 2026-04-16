<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:classes,name'],
        ]);

        ClassModel::create([
            'name'       => trim($request->name),
            'status'     => 0,
            'is_delete'  => 0,
            'created_by' => Auth::id(),
        ]);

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
            'name'   => ['required', 'string', 'max:100', 'unique:classes,name,' . $id],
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

        $class->update(['is_delete' => 1]);

        return redirect()->route('admin.sms.classes.index')
            ->with('success', 'Class deleted.');
    }
}
