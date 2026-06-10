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
        // First visit seeds the built-in roles (Principal, Teacher, …) for this school.
        Designation::ensureDefaultsSeeded();

        $designations = Designation::withCount(['employees' => fn ($q) => $q->where('is_delete', 0)])
            ->orderBy('name')->get();
        return view('tenant.sms.admin.employees.designation', compact('designations'));
    }

    /**
     * Re-create any missing built-in roles on demand (e.g. after the admin
     * deleted some). Never overwrites existing roles or their permissions.
     */
    public function restoreDefaultDesignations()
    {
        $created = Designation::seedDefaults();

        return back()->with('success', $created > 0
            ? "Added {$created} standard role".($created === 1 ? '' : 's').'.'
            : 'All standard roles are already present.');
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
