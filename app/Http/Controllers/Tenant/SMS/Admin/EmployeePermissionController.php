<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Support\PermissionList;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeePermissionController extends Controller
{
    /**
     * List all designations with how many permissions each has.
     * Designations are created/deleted in the Designation section — here we only assign permissions.
     */
    public function index()
    {
        // Ensure the built-in roles exist before listing them for permission editing.
        Designation::ensureDefaultsSeeded();

        $designations = Designation::withCount(['employees' => fn ($q) => $q->where('is_delete', 0)])
            ->orderBy('name')->get();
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
        $allowedPermissions = array_keys(PermissionList::all());

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);

        Designation::findOrFail($id)->update([
            'permissions' => array_values(array_unique($request->permissions ?? [])),
        ]);

        return redirect()->route('admin.employees.permissions')
            ->with('success', 'Permissions updated for designation.');
    }
}
