<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use App\Models\Department;
use App\Models\Designation;
use App\Models\HomeworkModel;
use App\Models\IdCardTemplate;
use App\Models\StaffAdvanceSalary;
use App\Models\StaffAward;
use App\Models\StaffContract;
use App\Models\StaffDuty;
use App\Models\StaffHealthRecord;
use App\Models\StaffLeaveApplication;
use App\Models\StaffLoan;
use App\Models\StaffPayslip;
use App\Models\StaffSalaryAssignment;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use App\Services\StudentIdentityCodeService;
use App\Support\PermissionList;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    use Exportable;

    /**
     * All user_types that belong to the "staff" pool managed here.
     *
     * 1 = School Admin (full access; designation permissions ignored for access)
     * 2 = Staff — librarians, accountants, teachers, etc. differ by Designation + permissions JSON
     */
    private const STAFF_TYPES = [1, 2];

    /** Human-readable labels for filters / display (see designation for job title). */
    public const ROLE_LABELS = [
        2 => 'Staff',
        1 => 'School Admin',
    ];

    public function index(Request $request)
    {
        $employees = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->when($request->filled('user_type'), fn ($q) => $q->where('user_type', $request->user_type))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('designation_id'), fn ($q) => $q->where('designation_id', $request->designation_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('name'), function ($q) use ($request) {
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$request->name.'%')
                    ->orWhere('last_name', 'like', '%'.$request->name.'%')
                    ->orWhere('email', 'like', '%'.$request->name.'%')
                    ->orWhere('username', 'like', '%'.$request->name.'%')
                    ->orWhere('mobile_number', 'like', '%'.$request->name.'%'));
            })
            ->with(['designation', 'department'])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('tenant.sms.admin.employees.index', [
            'employees' => $employees,
            'roleLabels' => self::ROLE_LABELS,
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'idCardTemplates' => IdCardTemplate::getForStaff(),
            'certificateTemplates' => CertificateTemplate::getActive('employee'),
            'permissionGroups' => PermissionList::groups(),
        ]);
    }

    public function show($id)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->with(['designation', 'department'])
            ->findOrFail($id);

        $eid = $employee->id;

        // Attendance — summary by type + recent records.
        $attendanceSummary = Schema::hasTable('teacher_attendances')
            ? TeacherAttendanceModel::where('teacher_id', $eid)
                ->selectRaw('attendance_type, COUNT(*) as total')
                ->groupBy('attendance_type')
                ->pluck('total', 'attendance_type')
            : collect();
        $recentAttendance = Schema::hasTable('teacher_attendances')
            ? TeacherAttendanceModel::where('teacher_id', $eid)
                ->orderByDesc('attendance_date')
                ->limit(10)
                ->get()
            : collect();

        // Payroll — recent payslips, current salary template, active contract.
        $payslips = Schema::hasTable('staff_payslips')
            ? StaffPayslip::where('employee_id', $eid)
                ->orderByDesc('salary_year')->orderByDesc('salary_month')
                ->limit(8)->get()
            : collect();
        $salaryAssignment = Schema::hasTable('staff_salary_assignments')
            ? StaffSalaryAssignment::with('template')
                ->where('employee_id', $eid)
                ->orderByDesc('effective_from')
                ->first()
            : null;
        $activeContract = Schema::hasTable('staff_contracts')
            ? StaffContract::where('staff_id', $eid)
                ->orderByDesc('contract_start_date')
                ->first()
            : null;

        // Leave applications.
        $leaveApplications = Schema::hasTable('staff_leave_applications')
            ? StaffLeaveApplication::with('category')
                ->where('employee_id', $eid)
                ->orderByDesc('start_date')
                ->limit(8)->get()
            : collect();

        // Homework created by this staff member (teachers).
        $homeworkCreated = Schema::hasTable('homeworks')
            ? HomeworkModel::with(['classRoom', 'subject'])
                ->where('created_by', $eid)
                ->where('is_delete', 0)
                ->orderByDesc('homework_date')
                ->limit(8)->get()
            : collect();

        // Awards / recognitions.
        $awards = Schema::hasTable('staff_awards')
            ? StaffAward::where('employee_id', $eid)
                ->orderByDesc('given_date')
                ->limit(6)->get()
            : collect();

        // Duties.
        $duties = Schema::hasTable((new StaffDuty)->getTable())
            ? StaffDuty::where('staff_id', $eid)
                ->orderByDesc('duty_date')
                ->limit(8)->get()
            : collect();

        // Health record (latest).
        $healthRecord = Schema::hasTable((new StaffHealthRecord)->getTable())
            ? StaffHealthRecord::where('staff_id', $eid)
                ->orderByDesc('id')
                ->first()
            : null;

        // Loans & salary advances.
        $loans = Schema::hasTable((new StaffLoan)->getTable())
            ? StaffLoan::where('employee_id', $eid)
                ->orderByDesc('disbursed_date')
                ->limit(8)->get()
            : collect();
        $advances = Schema::hasTable((new StaffAdvanceSalary)->getTable())
            ? StaffAdvanceSalary::where('employee_id', $eid)
                ->orderByDesc('applied_on')
                ->limit(8)->get()
            : collect();

        return view('tenant.sms.admin.employees.show', [
            'employee'           => $employee,
            'roleLabels'         => self::ROLE_LABELS,
            'attendanceSummary'  => $attendanceSummary,
            'recentAttendance'   => $recentAttendance,
            'payslips'           => $payslips,
            'salaryAssignment'   => $salaryAssignment,
            'activeContract'     => $activeContract,
            'leaveApplications'  => $leaveApplications,
            'homeworkCreated'    => $homeworkCreated,
            'awards'             => $awards,
            'duties'             => $duties,
            'healthRecord'       => $healthRecord,
            'loans'              => $loans,
            'advances'           => $advances,
        ]);
    }

    /**
     * Staff identity QR — SVG, reuses the shared identity-code service.
     */
    public function identityQr($id, StudentIdentityCodeService $codes)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->findOrFail($id);

        return response($codes->qrSvg($employee), 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Staff identity barcode — SVG.
     */
    public function identityBarcode($id, StudentIdentityCodeService $codes)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->findOrFail($id);

        return response($codes->barcodeSvg($employee), 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Reset-only password: generate a new password, save it (hashed) and return
     * it once for the admin to share. Nothing recoverable is stored. Permission
     * is enforced by the can_access:create_user route middleware.
     */
    public function resetPassword($id)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->findOrFail($id);

        $newPassword = Str::password(10, true, true, false, false);
        $employee->password = Hash::make($newPassword);
        $employee->must_change_password = true; // force change of this temp password
        $employee->save();

        // Force re-login everywhere (mobile tokens) with the new password.
        if (method_exists($employee, 'tokens')) {
            $employee->tokens()->delete();
        }

        return response()->json([
            'success'  => true,
            'name'     => trim($employee->name.' '.($employee->last_name ?? '')),
            'username' => $employee->username,
            'password' => $newPassword,
        ]);
    }

    public function create()
    {
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        $suggestedUsername = User::generateUsername(tenant('subdomain'), 'e');
        $recentUsernames = User::whereIn('user_type', self::STAFF_TYPES)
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
            'username'         => ['required', 'string', 'max:60',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId)],
            'email'            => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->whereNotNull('email'),
            ],
            'password'         => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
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
        $employee->user_type       = (int) $request->user_type;
        $employee->tenant_id       = $tenantId;
        $employee->status          = $request->status;
        $employee->joining_date    = $request->joining_date;
        $employee->designation_id  = $request->designation_id  ?: null;
        $employee->department_id   = $request->department_id   ?: null;
        $employee->qualification   = $request->qualification   ?: null;
        $employee->work_experience = $request->work_experience ?: null;   // FIX: was never saved
        $employee->total_experience= $request->total_experience?: null;
        $employee->name            = trim($request->name);
        $employee->last_name       = $request->filled('last_name')   ? trim($request->last_name)    : null;
        $employee->gender          = $request->gender          ?: null;
        $employee->religion        = $request->religion        ?: null;
        $employee->blood_group     = $request->blood_group     ?: null;
        $employee->date_of_birth   = $request->date_of_birth   ?: null;
        $employee->mobile_number   = $request->filled('mobile_number') ? trim($request->mobile_number) : null;
        $employee->email           = $request->filled('email') ? trim($request->email) : null;
        $employee->username        = trim($request->username);  // FIX: respect admin's choice
        $employee->password        = Hash::make($request->password);
        // Nepal address
        $employee->perm_province = $request->perm_province;
        $employee->perm_district = $request->perm_district;
        $employee->perm_municipality = $request->perm_municipality;
        $employee->perm_address = $request->perm_address;
        $employee->temp_province = $request->temp_province;
        $employee->temp_district = $request->temp_district;
        $employee->temp_municipality = $request->temp_municipality;
        $employee->temp_address = $request->temp_address;
        // Social
        $employee->facebook = $request->facebook;
        $employee->twitter = $request->twitter;
        $employee->linkedin = $request->linkedin;
        // Bank
        $employee->skip_bank_details = $request->boolean('skip_bank_details');
        $employee->bank_name = $request->bank_name;
        $employee->holder_name = $request->holder_name;
        $employee->bank_branch = $request->bank_branch;
        $employee->bank_address = $request->bank_address;
        $employee->ifsc_code = $request->ifsc_code;
        $employee->account_no = $request->account_no;
        // Profile picture
        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $name = Str::slug(trim($request->name)).'-'.time().'.'.$file->getClientOriginalExtension();
            $employee->profile_pic = $file->storeAs("tenant/{$tenantId}/profile", $name, 'public');
        }

        $employee->must_change_password = true; // admin-set password — force change on first login
        $employee->save();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee added successfully.');
    }

    public function edit($id)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)->where('is_delete', 0)->findOrFail($id);
        $departments = Department::orderBy('name')->get();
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
            // Only check uniqueness if username actually changed — avoids false "already taken" on own record
            'username'         => array_filter([
                'nullable', 'string', 'max:60',
                $request->input('username') !== $employee->username
                    ? Rule::unique('users', 'username')->where('tenant_id', $tenantId)
                    : null,
            ]),
            'email'            => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($id)->whereNotNull('email'),
            ],
            // Only enforce confirmed rule when the admin actually typed a new password
            'password'         => array_filter([
                'nullable', 'string', \Illuminate\Validation\Rules\Password::defaults(),
                $request->filled('password') ? 'confirmed' : null,
            ]),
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
        $employee->designation_id   = $request->designation_id   ?: null;
        $employee->department_id    = $request->department_id    ?: null;
        $employee->qualification    = $request->qualification    ?: null;
        $employee->work_experience  = $request->work_experience  ?: null; // FIX: was never saved
        $employee->total_experience = $request->total_experience ?: null;
        $employee->name             = trim($request->name);
        $employee->last_name        = $request->filled('last_name')     ? trim($request->last_name)     : null;
        $employee->gender           = $request->gender           ?: null;
        $employee->religion         = $request->religion         ?: null;
        $employee->blood_group      = $request->blood_group      ?: null;
        $employee->date_of_birth    = $request->date_of_birth    ?: null;
        $employee->mobile_number    = $request->filled('mobile_number') ? trim($request->mobile_number) : null;
        $employee->email            = $request->filled('email')  ? trim($request->email) : null;
        // Update username only if a new one was submitted
        if ($request->filled('username')) {
            $employee->username = trim($request->username);
        }
        $employee->perm_province    = $request->perm_province    ?: null;
        $employee->perm_district    = $request->perm_district    ?: null;
        $employee->perm_municipality= $request->perm_municipality?: null;
        $employee->perm_address     = $request->perm_address     ?: null;
        $employee->temp_province    = $request->temp_province    ?: null;
        $employee->temp_district    = $request->temp_district    ?: null;
        $employee->temp_municipality= $request->temp_municipality?: null;
        $employee->temp_address     = $request->temp_address     ?: null;
        $employee->facebook         = $request->facebook         ?: null;
        $employee->twitter          = $request->twitter          ?: null;
        $employee->linkedin         = $request->linkedin         ?: null;
        $employee->skip_bank_details= $request->boolean('skip_bank_details');
        $employee->bank_name        = $request->bank_name        ?: null;
        $employee->holder_name      = $request->holder_name      ?: null;
        $employee->bank_branch      = $request->bank_branch      ?: null;
        $employee->bank_address     = $request->bank_address     ?: null;
        $employee->ifsc_code        = $request->ifsc_code        ?: null;
        $employee->account_no       = $request->account_no       ?: null;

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
        // Prevent an admin from deleting their own account
        if ((int) $id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->findOrFail($id);

        $employee->update(['is_delete' => 1]);

        // Revoke all Sanctum API tokens immediately
        $employee->tokens()->delete();

        // Invalidate web sessions (requires database session driver)
        \DB::table('sessions')->where('user_id', $id)->delete();

        return back()->with('success', 'Employee deleted and session revoked.');
    }

    public function updatePersonalPermissions(Request $request, $id)
    {
        $employee = User::whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->with('designation')
            ->findOrFail($id);

        $allowedPermissions = array_keys(PermissionList::all());

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);

        $selectedPermissions = array_values(array_unique($validated['permissions'] ?? []));
        $inheritedPermissions = $employee->inheritedPermissions();

        $employee->permissions = array_values(array_diff($selectedPermissions, $inheritedPermissions));
        $employee->save();

        return back()->with('success', 'Personal permissions updated for '.$employee->name.'.');
    }

    protected function getExportData(array $ids = [])
    {
        return User::with(['designation', 'department'])
            ->whereIn('user_type', self::STAFF_TYPES)
            ->where('is_delete', 0)
            ->when(! empty($ids), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get()
            ->map(fn ($employee) => [
                trim($employee->name.' '.$employee->last_name),
                $employee->department?->name ?? '—',
                $employee->designationModel()?->name ?? '—',
                self::ROLE_LABELS[$employee->user_type] ?? 'Staff',
                $employee->email ?? '—',
                $employee->username ?? '—',
                $employee->mobile_number ?? '—',
                ($employee->status ?? 1) ? 'Enabled' : 'Disabled',
            ]);
    }

    protected function exportColumns(): array
    {
        return ['Name', 'Department', 'Designation', 'Access Level', 'Email', 'Username', 'Phone', 'Status'];
    }

    protected function exportFilename(): string
    {
        return 'employees';
    }
}
