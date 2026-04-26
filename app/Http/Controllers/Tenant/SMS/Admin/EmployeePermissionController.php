<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Support\PermissionList;
use Illuminate\Http\Request;

class EmployeePermissionController extends Controller
{
    /**
     * List all designations with how many permissions each has.
     * Designations are created/deleted in the Designation section — here we only assign permissions.
     */
    public function index()
    {
        $designations = Designation::withCount('employees')->orderBy('name')->get();
        return view('tenant.sms.admin.employees.permissions', compact('designations'));
    }

    /**
     * Show the permission checkbox grid for one designation.
     */
    public function edit(int $id)
    {
        $designation = Designation::findOrFail($id);
        $groups      = PermissionList::groups();
        return view('tenant.sms.admin.employees.permission_form', compact('designation', 'groups'));
    }

    /**
     * Save the permission array back to the designation.
     */
    public function update(Request $request, int $id)
    {
        $request->validate([
            'permissions' => 'nullable|array',
        ]);

        Designation::findOrFail($id)->update([
            'permissions' => $request->permissions ?? [],
        ]);

        return redirect()->route('admin.employees.permissions')
            ->with('success', 'Permissions updated for designation.');
    }
}
