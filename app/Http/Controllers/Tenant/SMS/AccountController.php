<?php

namespace App\Http\Controllers\Tenant\SMS;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function edit()
    {
        return view('tenant.sms.account.edit', [
            'getRecord' => auth()->user(),
            'header_title' => 'My Account',
            'portal' => $this->portal(),
            'academic' => $this->academicDetails(auth()->user()),
        ]);
    }

    /**
     * Academic identity rows for a student's account page: school class/section for
     * a regular student, or programme/batch for a higher-ed student.
     */
    private function academicDetails($user): array
    {
        if ((int) $user->user_type !== 3) {
            return [];
        }

        // Higher-ed students have no class_id; they enrol into a programme + batch.
        if (! $user->class_id && method_exists($user, 'programEnrollments')) {
            $enrollment = $user->programEnrollments()->with(['program', 'batch'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->latest('id')
                ->first();

            if ($enrollment) {
                return [
                    'label' => 'Programme',
                    'rows' => array_filter([
                        'Programme' => optional($enrollment->program)->name,
                        'Batch' => optional($enrollment->batch)->name,
                        'Enrollment No.' => $enrollment->enrollment_number,
                    ]),
                ];
            }
        }

        $user->loadMissing(['myClass', 'mySection']);

        return [
            'label' => 'Class',
            'rows' => array_filter([
                'Class' => optional($user->myClass)->name,
                'Section' => optional($user->mySection)->name,
                'Roll No.' => $user->roll_number,
                'Admission No.' => $user->admission_number,
            ]),
        ];
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        if (! $this->canEditProfile((int) $user->user_type)) {
            return back()->with('error', 'Profile editing is disabled by school settings.');
        }

        $uploadMaxKb = max(1, min(25, (int) SiteSetting::get('upload_max_mb', 5))) * 1024;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->ignore($user->id)
                    ->where(fn ($query) => $query->where('tenant_id', tenant('id'))),
            ],
            'mobile_number' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'date_of_birth' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:20'],
            'religion' => ['nullable', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'current_address' => ['nullable', 'string', 'max:300'],
            'permanent_address' => ['nullable', 'string', 'max:300'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'holder_name' => ['nullable', 'string', 'max:150'],
            'bank_branch' => ['nullable', 'string', 'max:150'],
            'account_no' => ['nullable', 'string', 'max:80'],
            'ifsc_code' => ['nullable', 'string', 'max:80'],
            'profile_pic' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $uploadMaxKb],
        ]);

        if ($request->hasFile('profile_pic')) {
            if ($user->profile_pic) {
                Storage::disk('public')->delete($user->profile_pic);
            }

            $data['profile_pic'] = $request->file('profile_pic')
                ->store('tenant/' . tenant('id') . '/profile', 'public');
        }

        // Audit S4: Detect and log bank detail changes — salary redirection risk
        $bankFields  = ['bank_name', 'holder_name', 'bank_branch', 'account_no', 'ifsc_code'];
        $bankChanged = collect($bankFields)->filter(fn ($f) =>
            isset($data[$f]) && (string) ($data[$f] ?? '') !== (string) ($user->getAttribute($f) ?? '')
        )->keys()->all();

        if (! empty($bankChanged)) {
            \Illuminate\Support\Facades\Log::channel('stack')->warning('[AccountController] Bank details changed', [
                'tenant_id'     => tenant('id'),
                'user_id'       => $user->id,
                'user_name'     => trim($user->name . ' ' . $user->last_name),
                'changed_fields'=> $bankChanged,
                'ip'            => $request->ip(),
                'user_agent'    => $request->userAgent(),
                'timestamp'     => now()->toIso8601String(),
            ]);
        }

        // Audit S5: Warn if email is being changed (no reverification required — just flag)
        if (isset($data['email']) && $data['email'] !== $user->email && ! empty($data['email'])) {
            \Illuminate\Support\Facades\Log::channel('stack')->info('[AccountController] Email changed', [
                'tenant_id' => tenant('id'),
                'user_id'   => $user->id,
                'old_email' => $user->email,
                'new_email' => $data['email'],
                'ip'        => $request->ip(),
            ]);
        }

        $user->fill($data);
        $user->save();

        $msg = 'Account updated successfully.';
        if (! empty($bankChanged)) {
            $msg .= ' Bank details updated — this has been logged for security.';
        }

        return back()->with('success', $msg);
    }

    public function password()
    {
        return view('tenant.sms.account.password', [
            'getRecord' => auth()->user(),
            'header_title' => 'Change Password',
            'portal' => $this->portal(),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
        ]);

        $user = auth()->user();
        $user->password = Hash::make($request->password);
        $user->must_change_password = false;
        $user->save();

        // Session & device hardening (P2.4): sign the user out of every OTHER
        // device, then rotate the current session id. Targets the database
        // session driver's user_id column and excludes the current session, so
        // the user stays logged in here. Guarded so it never errors on other
        // session drivers.
        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
        $request->session()->regenerate();

        return back()->with('success', 'Password changed. You have been signed out of other devices.');
    }

    private function portal(): array
    {
        $type = auth()->user()?->user_type ?? 1;

        return match ((int) $type) {
            3 => [
                'label' => 'Student',
                'icon' => 'bi-mortarboard-fill',
                'accent' => '#f59e0b',
                'dashboard' => route('sms.student.dashboard'),
                'account' => route('sms.student.account'),
                'password' => route('sms.student.password'),
            ],
            4 => [
                'label' => 'Parent',
                'icon' => 'bi-house-heart-fill',
                'accent' => '#06b6d4',
                'dashboard' => route('sms.parent.dashboard'),
                'account' => route('sms.parent.account'),
                'password' => route('sms.parent.password'),
            ],
            2, 5, 6 => $this->staffPortal((int) $type),
            default => [
                'label' => 'Administrator',
                'icon' => 'bi-shield-lock-fill',
                'accent' => '#ef4444',
                'dashboard' => route('admin.dashboard'),
                'account' => route('admin.account'),
                'password' => route('admin.password'),
            ],
        };
    }

    private function staffPortal(int $type): array
    {
        $label = match ($type) {
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'Employee',
        };

        $icon = match ($type) {
            5 => 'bi-calculator-fill',
            6 => 'bi-book-fill',
            default => 'bi-person-workspace',
        };

        return [
            'label' => $label,
            'icon' => $icon,
            'accent' => '#22c55e',
            'dashboard' => route('sms.employee.dashboard'),
            'account' => route('sms.employee.account'),
            'password' => route('sms.employee.password'),
        ];
    }

    private function canEditProfile(int $userType): bool
    {
        return match ($userType) {
            3 => SiteSetting::get('allow_student_profile_edit', 'true') === 'true',
            4 => SiteSetting::get('allow_parent_profile_edit', 'true') === 'true',
            2, 5, 6 => SiteSetting::get('allow_employee_profile_edit', 'true') === 'true',
            default => true,
        };
    }
}
