<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use Illuminate\Http\Request;

/**
 * EmployeeSettingController
 *
 * Manages Department and Designation master data for the Employee module.
 * These are tenant-scoped records (using HasTenantScope on models).
 *
 * Rule 3 (Thin Controllers): validation + model calls only.
 */
class EmployeeSettingController extends Controller
{
    // ══════════════════════════════════════════════════════════════════
    //  DEPARTMENTS
    // ══════════════════════════════════════════════════════════════════

    public function department()
    {
        $departments = Department::orderBy('name')->get();
        return view('tenant.sms.admin.employees.department', compact('departments'));
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        Department::create($data);
        return back()->with('success', 'Department added successfully.');
    }

    public function updateDepartment(Request $request, int $id)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        Department::findOrFail($id)->update($data);
        return back()->with('success', 'Department updated.');
    }

    public function destroyDepartment(int $id)
    {
        Department::findOrFail($id)->delete();
        return back()->with('success', 'Department deleted.');
    }

    // ══════════════════════════════════════════════════════════════════
    //  DESIGNATIONS
    // ══════════════════════════════════════════════════════════════════

    public function designation()
    {
        $designations = Designation::orderBy('name')->get();
        return view('tenant.sms.admin.employees.designation', compact('designations'));
    }

    public function storeDesignation(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        Designation::create($data);
        return back()->with('success', 'Designation added successfully.');
    }

    public function updateDesignation(Request $request, int $id)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        Designation::findOrFail($id)->update($data);
        return back()->with('success', 'Designation updated.');
    }

    public function destroyDesignation(int $id)
    {
        Designation::findOrFail($id)->delete();
        return back()->with('success', 'Designation deleted.');
    }
}
