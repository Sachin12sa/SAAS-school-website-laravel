<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeSettingController extends Controller
{
    // ══════════════════════════════════════════════════════════════════
    //  DEPARTMENTS
    // ══════════════════════════════════════════════════════════════════

    public function department()
    {
        $departments = Department::withCount(['employees' => fn ($q) => $q->where('is_delete', 0)])
            ->orderBy('name')->get();
        return view('tenant.sms.admin.employees.department', compact('departments'));
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                Rule::unique('departments', 'name')->where('tenant_id', tenant('id'))],
        ]);
        Department::create($data);
        return back()->with('success', 'Department added successfully.');
    }

    public function updateDepartment(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                Rule::unique('departments', 'name')->where('tenant_id', tenant('id'))->ignore($id)],
        ]);
        Department::findOrFail($id)->update($data);
        return back()->with('success', 'Department updated.');
    }

    public function destroyDepartment(int $id)
    {
        Department::findOrFail($id);
        // NULL out FK on employees so no orphaned references remain
        User::where('department_id', $id)->update(['department_id' => null]);
        Department::destroy($id);
        return back()->with('success', 'Department deleted.');
    }

    // ══════════════════════════════════════════════════════════════════
    //  DESIGNATIONS
    // ══════════════════════════════════════════════════════════════════

    public function designation()
    {
        $designations = Designation::withCount(['employees' => fn ($q) => $q->where('is_delete', 0)])
            ->orderBy('name')->get();
        return view('tenant.sms.admin.employees.designation', compact('designations'));
    }

    public function storeDesignation(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                Rule::unique('designations', 'name')->where('tenant_id', tenant('id'))],
        ]);
        Designation::create($data);
        return back()->with('success', 'Designation added successfully.');
    }

    public function updateDesignation(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                Rule::unique('designations', 'name')->where('tenant_id', tenant('id'))->ignore($id)],
        ]);
        Designation::findOrFail($id)->update($data);
        return back()->with('success', 'Designation updated.');
    }

    public function destroyDesignation(int $id)
    {
        Designation::findOrFail($id);
        // NULL out FK on employees before deleting
        User::where('designation_id', $id)->update(['designation_id' => null]);
        Designation::destroy($id);
        return back()->with('success', 'Designation deleted.');
    }
}
