<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Faculty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FacultyController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.higher_ed.faculty.index', [
            'getRecord' => Faculty::getRecord(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.higher_ed.faculty.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'status'      => ['required', 'in:0,1'],
        ]);

        Faculty::create([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status'      => $data['status'],
            'is_delete'   => 0,
            'created_by'  => Auth::id(),
        ]);

        return redirect()->route('admin.higher-ed.faculties.index')
            ->with('success', 'Faculty "' . $request->name . '" created successfully.');
    }

    public function edit(int $id)
    {
        $faculty = Faculty::findOrFail($id);
        return view('tenant.sms.admin.higher_ed.faculty.edit', compact('faculty'));
    }

    public function update(Request $request, int $id)
    {
        $faculty = Faculty::findOrFail($id);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'status'      => ['required', 'in:0,1'],
        ]);

        $faculty->update([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status'      => $data['status'],
        ]);

        return redirect()->route('admin.higher-ed.faculties.index')
            ->with('success', 'Faculty updated successfully.');
    }

    public function destroy(int $id)
    {
        $faculty = Faculty::findOrFail($id);

        if ($faculty->programs()->count() > 0) {
            return back()->with('error', 'Cannot delete: this faculty has programs assigned to it.');
        }

        $faculty->update(['is_delete' => 1]);

        return redirect()->route('admin.higher-ed.faculties.index')
            ->with('success', 'Faculty deleted.');
    }
}
