<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * All user_types that belong to the "staff" pool managed here.
     *
     * 1 = School Admin / Principal
     * 2 = Teacher / General Staff
     * 5 = Accountant
     * 6 = Librarian
     *
     * Librarians and accountants are created here by choosing their role
     * from the dropdown. Their designation/department further identifies
     * their position (e.g. "Head Librarian", "Senior Accountant").
     */
    private const STAFF_TYPES = [1, 2, 5, 6];

    /** Human-readable labels shown in the role dropdown on the form. */
    public const ROLE_LABELS = [
        2 => 'Teacher / Staff',
        5 => 'Accountant',
        6 => 'Librarian',
        1 => 'School Admin',
    ];

    public function index(Request $request)
    {
        $employees = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->when($request->filled('user_type'), fn ($q) => $q->where('user_type', $request->user_type))
            ->when($request->filled('name'), function ($q) use ($request) {
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%' . $request->name . '%')
                    ->orWhere('last_name', 'like', '%' . $request->name . '%'));
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('tenant.sms.admin.employees.index', [
            'employees'  => $employees,
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function create()
    {
        $departments  = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        $suggestedUsername = User::generateUsername(tenant('subdomain'), 'e');
        $recentUsernames   = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->whereNotNull('username')
            ->orderByDesc('id')
            ->limit(6)
            ->pluck('username');

        return view('tenant.sms.admin.employees.create',
            compact('departments', 'designations', 'suggestedUsername', 'recentUsernames')
            + ['roleLabels' => self::ROLE_LABELS]);
    }

    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $request->validate([
            'user_type'        => ['required', 'integer', Rule::in(array_keys(self::ROLE_LABELS))],
            'joining_date'     => 'required|date',
            'status'           => 'required|in:0,1',
            'designation_id'   => 'nullable|integer',
            'department_id'    => 'nullable|integer',
            'qualification'    => 'nullable|string|max:255',
            'work_experience'  => 'nullable|string|max:255',
            'total_experience' => 'nullable|string|max:100',
            'name'             => 'required|string|max:120',
            'last_name'        => 'nullable|string|max:120',
            'gender'           => 'nullable|in:Male,Female,Other',
            'religion'         => 'nullable|string|max:100',
            'blood_group'      => 'nullable|string|max:10',
            'date_of_birth'    => 'nullable|date',
            'mobile_number'    => 'nullable|string|max:20',
            'email'            => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->whereNotNull('email'),
            ],
            'password'         => 'required|string|min:6|confirmed',
            'profile_pic'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'perm_province'    => 'nullable|string|max:100',
            'perm_district'    => 'nullable|string|max:100',
            'perm_municipality'=> 'nullable|string|max:150',
            'perm_address'     => 'nullable|string|max:255',
            'temp_province'    => 'nullable|string|max:100',
            'temp_district'    => 'nullable|string|max:100',
            'temp_municipality'=> 'nullable|string|max:150',
            'temp_address'     => 'nullable|string|max:255',
            'facebook'         => 'nullable|max:255',
            'twitter'          => 'nullable|max:255',
            'linkedin'         => 'nullable|max:255',
            'skip_bank_details'=> 'nullable|boolean',
            'bank_name'        => 'nullable|string|max:150',
            'holder_name'      => 'nullable|string|max:150',
            'bank_branch'      => 'nullable|string|max:150',
            'bank_address'     => 'nullable|string|max:255',
            'ifsc_code'        => 'nullable|string|max:50',
            'account_no'       => 'nullable|string|max:50',
        ]);

        $employee = new User;
        $employee->user_type        = (int) $request->user_type;
        $employee->tenant_id        = $tenantId;
        $employee->status           = $request->status;
        $employee->joining_date     = $request->joining_date;
        $employee->designation_id   = $request->designation_id ?: null;
        $employee->department_id    = $request->department_id ?: null;
        $employee->qualification    = $request->qualification;
        $employee->total_experience = $request->total_experience;
        $employee->name             = trim($request->name);
        $employee->last_name        = trim($request->last_name);
        $employee->gender           = $request->gender;
        $employee->religion         = $request->religion;
        $employee->blood_group      = $request->blood_group;
        $employee->date_of_birth    = $request->date_of_birth ?: null;
        $employee->mobile_number    = trim($request->mobile_number);
        $employee->email            = $request->filled('email') ? trim($request->email) : null;
        $employee->username         = User::generateUsername(tenant('subdomain'), 'e');
        $employee->password         = Hash::make($request->password);
        // Nepal address
        $employee->perm_province    = $request->perm_province;
        $employee->perm_district    = $request->perm_district;
        $employee->perm_municipality= $request->perm_municipality;
        $employee->perm_address     = $request->perm_address;
        $employee->temp_province    = $request->temp_province;
        $employee->temp_district    = $request->temp_district;
        $employee->temp_municipality= $request->temp_municipality;
        $employee->temp_address     = $request->temp_address;
        // Social
        $employee->facebook         = $request->facebook;
        $employee->twitter          = $request->twitter;
        $employee->linkedin         = $request->linkedin;
        // Bank
        $employee->skip_bank_details= $request->boolean('skip_bank_details');
        $employee->bank_name        = $request->bank_name;
        $employee->holder_name      = $request->holder_name;
        $employee->bank_branch      = $request->bank_branch;
        $employee->bank_address     = $request->bank_address;
        $employee->ifsc_code        = $request->ifsc_code;
        $employee->account_no       = $request->account_no;
        // Profile picture
        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $name = Str::slug(trim($request->name)).'-'.time().'.'.$file->getClientOriginalExtension();
            $employee->profile_pic = $file->storeAs("tenant/{$tenantId}/profile", $name, 'public');
        }

        $employee->save();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee added successfully.');
    }

    public function edit($id)
    {
        $employee     = User::whereIn('user_type', self::STAFF_TYPES)->where('is_delete', 0)->findOrFail($id);
        $departments  = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        return view('tenant.sms.admin.employees.edit', compact('employee', 'departments', 'designations')
            + ['roleLabels' => self::ROLE_LABELS]);
    }

    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $employee = User::whereIn('user_type', self::STAFF_TYPES)->where('is_delete', 0)->findOrFail($id);

        $request->validate([
            'user_type'        => ['required', 'integer', Rule::in(array_keys(self::ROLE_LABELS))],
            'joining_date'     => 'required|date',
            'status'           => 'required|in:0,1',
            'designation_id'   => 'nullable|integer',
            'department_id'    => 'nullable|integer',
            'qualification'    => 'nullable|string|max:255',
            'work_experience'  => 'nullable|string|max:255',
            'total_experience' => 'nullable|string|max:100',
            'name'             => 'required|string|max:120',
            'last_name'        => 'nullable|string|max:120',
            'gender'           => 'nullable|in:Male,Female,Other',
            'religion'         => 'nullable|string|max:100',
            'blood_group'      => 'nullable|string|max:10',
            'date_of_birth'    => 'nullable|date',
            'mobile_number'    => 'nullable|string|max:20',
            'email'            => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($id)->whereNotNull('email'),
            ],
            'password'         => 'nullable|string|min:6|confirmed',
            'profile_pic'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'perm_province'    => 'nullable|string|max:100',
            'perm_district'    => 'nullable|string|max:100',
            'perm_municipality'=> 'nullable|string|max:150',
            'perm_address'     => 'nullable|string|max:255',
            'temp_province'    => 'nullable|string|max:100',
            'temp_district'    => 'nullable|string|max:100',
            'temp_municipality'=> 'nullable|string|max:150',
            'temp_address'     => 'nullable|string|max:255',
            'facebook'         => 'nullable|max:255',
            'twitter'          => 'nullable|max:255',
            'linkedin'         => 'nullable|max:255',
            'skip_bank_details'=> 'nullable|boolean',
            'bank_name'        => 'nullable|string|max:150',
            'holder_name'      => 'nullable|string|max:150',
            'bank_branch'      => 'nullable|string|max:150',
            'bank_address'     => 'nullable|string|max:255',
            'ifsc_code'        => 'nullable|string|max:50',
            'account_no'       => 'nullable|string|max:50',
        ]);

        $employee->user_type        = (int) $request->user_type;
        $employee->status           = $request->status;
        $employee->joining_date     = $request->joining_date;
        $employee->designation_id   = $request->designation_id ?: null;
        $employee->department_id    = $request->department_id ?: null;
        $employee->qualification    = $request->qualification;
        $employee->total_experience = $request->total_experience;
        $employee->name             = trim($request->name);
        $employee->last_name        = trim($request->last_name);
        $employee->gender           = $request->gender;
        $employee->religion         = $request->religion;
        $employee->blood_group      = $request->blood_group;
        $employee->date_of_birth    = $request->date_of_birth ?: null;
        $employee->mobile_number    = trim($request->mobile_number);
        $employee->email            = $request->filled('email') ? trim($request->email) : null;
        $employee->perm_province    = $request->perm_province;
        $employee->perm_district    = $request->perm_district;
        $employee->perm_municipality= $request->perm_municipality;
        $employee->perm_address     = $request->perm_address;
        $employee->temp_province    = $request->temp_province;
        $employee->temp_district    = $request->temp_district;
        $employee->temp_municipality= $request->temp_municipality;
        $employee->temp_address     = $request->temp_address;
        $employee->facebook         = $request->facebook;
        $employee->twitter          = $request->twitter;
        $employee->linkedin         = $request->linkedin;
        $employee->skip_bank_details= $request->boolean('skip_bank_details');
        $employee->bank_name        = $request->bank_name;
        $employee->holder_name      = $request->holder_name;
        $employee->bank_branch      = $request->bank_branch;
        $employee->bank_address     = $request->bank_address;
        $employee->ifsc_code        = $request->ifsc_code;
        $employee->account_no       = $request->account_no;

        if ($request->filled('password')) {
            $employee->password = Hash::make($request->password);
        }

        if ($request->hasFile('profile_pic')) {
            if ($employee->profile_pic && Storage::disk('public')->exists($employee->profile_pic)) {
                Storage::disk('public')->delete($employee->profile_pic);
            }
            $file = $request->file('profile_pic');
            $name = Str::slug(trim($request->name)).'-'.time().'.'.$file->getClientOriginalExtension();
            $employee->profile_pic = $file->storeAs("tenant/{$tenantId}/profile", $name, 'public');
        }

        $employee->save();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy($id)
    {
        User::whereIn('user_type', self::STAFF_TYPES)->where('is_delete', 0)->findOrFail($id)->update(['is_delete' => 1]);

        return back()->with('success', 'Employee deleted.');
    }
}
