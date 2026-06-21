<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use App\Traits\HasProfilePic;
use App\Models\StaffContract;
use App\Models\StaffAvailability;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasTenantScope, HasProfilePic;

    protected $fillable = [
        'tenant_id', 'name', 'email', 'password', 'role', 'avatar',
        'must_change_password',
        'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
        'user_type',        // 0=cms, 1=admin, 2=employee, 3=student, 4=parent, 5=accountant, 6=librarian
        'middle_name',      'last_name',
        'admission_number', 'roll_number',
        'class_id',         'section_id',       'session_id',
        'promotion_status',
        'gender',           'date_of_birth',
        'date_of_joining',  'admission_date',
        'mobile_number',    'blood_group',
        'height',           'weight',           'religion',
        'occupation',       'marital_status',
        // Guardian / parent contact — merged onto the student record so that
        // notifications, fee reminders and report cards work without a separate
        // parent login account (Parent → Student merge, Phase 1).
        'father_name',      'mother_name',
        'guardian_name',    'guardian_relation',
        'guardian_phone',   'guardian_email',
        'current_address',  'permanent_address',
        'qualification',    'work_experience',
        'profile_pic',      'status',           'is_delete',
        'parent_id',
        // Employee-specific fields
        'username',
        'joining_date',
        'department_id',    'designation_id',
        'staff_role',                               // mobile-app role code: teacher|principal|...
        'total_experience',
        'facebook',         'twitter',          'linkedin',
        'skip_bank_details',
        'bank_name',        'holder_name',      'bank_branch',
        'bank_address',     'ifsc_code',        'account_no',
        'category_id',
        'perm_province',    'perm_district',    'perm_municipality', 'perm_address',
        'temp_province',    'temp_district',    'temp_municipality', 'temp_address',
        'access_role_id',   'permissions',
        // Student service allocation
        'transport_mode', 'accommodation_type', 'coaching_center', 'canteen_enrolled',
        // Notes
        'remarks',
        // Mobile app fields
        'fcm_token',        'last_api_login_at',    'notifications_last_read_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /**
     * Audit C6: Fields that must NEVER be mass-assigned via fill($request->all())
     * or create($request->all()). These control user privilege and tenant ownership.
     * Listed here for documentation — enforced by explicit field-by-field assignment
     * in all controllers that touch the User model.
     *
     * Although these are in $fillable (needed for seeding/migrations), any controller
     * receiving user input MUST validate these fields explicitly or not include them.
     *
     * Dangerous fields: user_type, tenant_id, is_delete, status, password
     * These fields elevate privilege, change tenant ownership, or bypass soft-delete.
     */
    public const PROTECTED_FIELDS = ['user_type', 'tenant_id', 'is_delete', 'status'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth'     => 'date',
            'joining_date'      => 'date',   // actual column name used in fillable
            'date_of_joining'   => 'date',   // keep for any legacy code
            'admission_date'    => 'date',
            'password'                    => 'hashed',
            'must_change_password'        => 'boolean',
            'two_factor_secret'           => 'encrypted',
            'two_factor_recovery_codes'   => 'encrypted:array',
            'two_factor_confirmed_at'     => 'datetime',
            'canteen_enrolled'            => 'boolean',
            'permissions'                 => 'array',
            'notifications_last_read_at'  => 'datetime',
        ];
    }

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Safe accessor that always returns the Designation MODEL (never the string column).
     *
     * Problem: the `users` table has BOTH a `designation` string column (role codes
     * like "teacher") AND a `designation()` Eloquent relationship. Laravel's
     * getAttribute() checks columns first, so $user->designation returns the string,
     * not the model. This method bypasses that by reading the relations array directly.
     *
     * Works with or without eager loading — falls back to a DB lookup via designation_id.
     */
    public function designationModel(): ?\App\Models\Designation
    {
        // If the relationship was eager-loaded, use that (no extra query)
        if ($this->relationLoaded('designation')) {
            $rel = $this->getRelation('designation');
            return $rel instanceof \App\Models\Designation ? $rel : null;
        }

        // Otherwise load via the FK (single query, cached in relations after first call)
        if ($this->designation_id) {
            $this->load('designation');
            $rel = $this->getRelation('designation');
            return $rel instanceof \App\Models\Designation ? $rel : null;
        }

        return null;
    }

    public function staffPayslips()
    {
        return $this->hasMany(StaffPayslip::class, 'employee_id');
    }

    public function salaryAssignment()
    {
        return $this->hasOne(StaffSalaryAssignment::class, 'employee_id');
    }

    public function staffContracts()
    {
        return $this->hasMany(StaffContract::class, 'staff_id');
    }

    public function activeStaffContract()
    {
        return $this->hasOne(StaffContract::class, 'staff_id')->where('status', 'active')->latest('id');
    }

    public function staffAvailabilities()
    {
        return $this->hasMany(StaffAvailability::class, 'staff_id');
    }

    public function newsPosts()
    {
        return $this->hasMany(NewsPost::class, 'author_id');
    }
    public function parents()
    {
        return $this->belongsToMany(
            User::class, 'student_parent', 'student_id', 'parent_id'
        );
    }

    /** Parent → many Students via pivot */
    public function students()
    {
        return $this->belongsToMany(
            User::class, 'student_parent', 'parent_id', 'student_id'
        );
    }

    /** Student → Section */
    public function section()
    {
        return $this->belongsTo(\App\Models\ClassSectionModel::class, 'section_id');
    }

    /** Student → Class (public website aliases used by portal templates) */
    public function myClass()
    {
        return $this->belongsTo(\App\Models\ClassModel::class, 'class_id');
    }

    /** Student → Section alias kept for the public website templates */
    public function mySection()
    {
        return $this->belongsTo(\App\Models\ClassSectionModel::class, 'section_id');
    }

    /** Any user → Academic Session */
    public function academicSession()
    {
        return $this->belongsTo(\App\Models\AcademicSessionModel::class, 'session_id');
    }

    public function programEnrollments()
    {
        return $this->hasMany(\App\Models\HigherEd\ProgramEnrollment::class, 'student_id');
    }

    public function studentHealthRecord()
    {
        return $this->hasOne(StudentHealthRecord::class, 'student_id');
    }

    public function staffHealthRecord()
    {
        return $this->hasOne(StaffHealthRecord::class, 'staff_id');
    }

    // ── Private session resolver ───────────────────────────────────────
    private static function resolveSessionFilter(): ?int
    {
        if (request('session_id')) return (int) request('session_id');
        return \App\Models\AcademicSessionModel::getCurrent()?->id;
    }

    // ── Username generation ───────────────────────────────────────────
    // $type: 'e' = employee, 's' = student, 'p' = parent
    // Produces: {subdomain}e001, {subdomain}s001, {subdomain}p001
    static public function generateUsername(string $subdomain, string $type = 'e'): string
    {
        $base   = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $subdomain)) . $type;
        $count  = self::withoutGlobalScope('tenant')
                      ->where('username', 'like', $base . '%')
                      ->count();
        do {
            $username = $base . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
            $exists   = self::withoutGlobalScope('tenant')
                            ->where('username', $username)->exists();
            $count++;
        } while ($exists);

        return $username;
    }

    // ── Single lookups ────────────────────────────────────────────────
    static public function getSingle($id)       { return self::find($id); }
    static public function getEmailSingle($e)   { return self::where('email',$e)->first(); }

    // ── Counts ─────────────────────────────────────────────────────────
    static public function getTotalUser(int $type): int
    {
        return self::where('user_type', $type)->where('is_delete', 0)->count();
    }

    // ── Admin ──────────────────────────────────────────────────────────
    static public function getAdmin()
    {
        return self::where('user_type', 1)->where('is_delete', 0)
            ->when(request('name'),  fn($q) => $q->where('name',  'like', '%'.request('name').'%'))
            ->when(request('email'), fn($q) => $q->where('email', 'like', '%'.request('email').'%'))
            ->orderByDesc('id')->paginate(10);
    }

    // ── Teacher ────────────────────────────────────────────────────────
        static public function getTeacher()
    {
        return self::select('users.*', 'classes.name as class_name')
            ->leftJoin('classes', 'classes.id', '=', 'users.class_id')
            ->where('users.user_type', 2)->where('users.is_delete', 0)
            ->when(request('name'),  fn($q) => $q->where('users.name',  'like', '%'.request('name').'%'))
            ->when(request('email'), fn($q) => $q->where('users.email', 'like', '%'.request('email').'%'))
            ->orderByDesc('users.id')->paginate(10);
    }

    static public function getTeacherClass()
    {
        return self::select('users.*', 'classes.name as class_name')
            ->leftJoin('classes', 'classes.id', '=', 'users.class_id')
            ->where('users.user_type', 2)->where('users.is_delete', 0)
            ->orderByDesc('users.id')->groupBy('users.id')->get();
    }

    // ── Student ────────────────────────────────────────────────────────
    static public function getStudent(array $sectionIds = [], array $classIds = [])
    {
        $sid = self::resolveSessionFilter();
        return self::select(
                'users.*',
                'classes.name as class_name',
                'class_sections.name as section_name',
                'academic_sessions.name as session_name'
            )
            // Higher-Ed program/batch (latest enrolment) so HE students show their
            // program instead of a blank K-12 class.
            ->addSelect(['he_program_name' => \Illuminate\Support\Facades\DB::table('programs')
                ->select('programs.name')
                ->join('program_enrollments', 'program_enrollments.program_id', '=', 'programs.id')
                ->whereColumn('program_enrollments.student_id', 'users.id')
                ->orderByDesc('program_enrollments.id')->limit(1)])
            ->addSelect(['he_batch_name' => \Illuminate\Support\Facades\DB::table('batches')
                ->select('batches.name')
                ->join('program_enrollments', 'program_enrollments.batch_id', '=', 'batches.id')
                ->whereColumn('program_enrollments.student_id', 'users.id')
                ->orderByDesc('program_enrollments.id')->limit(1)])
            ->addSelect(['he_enrollment_id' => \Illuminate\Support\Facades\DB::table('program_enrollments')
                ->select('program_enrollments.id')
                ->whereColumn('program_enrollments.student_id', 'users.id')
                ->orderByDesc('program_enrollments.id')->limit(1)])
            ->leftJoin('classes',           'classes.id',           '=', 'users.class_id')
            ->leftJoin('class_sections',    'class_sections.id',    '=', 'users.section_id')
            ->leftJoin('academic_sessions', 'academic_sessions.id', '=', 'users.session_id')
            ->where('users.user_type', 3)->where('users.is_delete', 0)
            // ── Teacher scope: restrict to assigned sections/classes ──
            ->when($sectionIds || $classIds, function ($q) use ($sectionIds, $classIds) {
                $q->where(function ($q2) use ($sectionIds, $classIds) {
                    if ($sectionIds) {
                        $q2->orWhereIn('users.section_id', $sectionIds);
                    }
                    if ($classIds) {
                        $q2->orWhere(function ($q3) use ($classIds) {
                            $q3->whereIn('users.class_id', $classIds)
                               ->whereNull('users.section_id');
                        });
                    }
                });
            })
            // Session scope — but Higher-Ed students (no session) are always kept.
            ->when($sid, fn ($q) => $q->where(function ($w) use ($sid) {
                $w->where('users.session_id', $sid)
                  ->orWhereExists(fn ($sub) => $sub->selectRaw('1')->from('program_enrollments')
                      ->whereColumn('program_enrollments.student_id', 'users.id'));
            }))
            ->when(request('name'),    fn($q) => $q->where('users.name',             'like', '%'.request('name').'%'))
            ->when(request('email'),   fn($q) => $q->where('users.email',            'like', '%'.request('email').'%'))
            ->when(request('admission_number'), fn($q) => $q->where('users.admission_number', 'like', '%'.request('admission_number').'%'))
            ->when(request('class_id'),   fn($q) => $q->where('users.class_id',   request('class_id')))
            ->when(request('section_id'), fn($q) => $q->where('users.section_id', request('section_id')))
            // Higher-Ed filters (program / batch) — match students with such an enrolment.
            ->when(request('program_id'), fn ($q) => $q->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('program_enrollments')->whereColumn('program_enrollments.student_id', 'users.id')
                ->where('program_enrollments.program_id', request('program_id'))))
            ->when(request('batch_id'), fn ($q) => $q->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('program_enrollments')->whereColumn('program_enrollments.student_id', 'users.id')
                ->where('program_enrollments.batch_id', request('batch_id'))))
            ->orderByDesc('users.id')
            // Respect ?per_page from the request (Flutter admin sends 500). Cap at 500.
            ->paginate(min((int) request('per_page', 50), 500));
    }

    static public function getStudents() // unpaginated version
    {
        $sid = self::resolveSessionFilter();
        return self::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->where('users.user_type', 3)->where('users.is_delete', 0)
            ->when($sid, fn($q) => $q->where('users.session_id', $sid))
            ->orderByDesc('users.id')->get();
    }

    static public function getStudentClass(int $class_id, ?int $section_id = null)
    {
        $sid = self::resolveSessionFilter();
        return self::select('users.id', 'users.name', 'users.last_name', 'users.roll_number', 'users.admission_number', 'users.section_id', 'users.profile_pic', 'users.status')
            ->where('users.user_type', 3)
            ->where('users.class_id', $class_id)
            ->where('users.is_delete', 0)
            ->when($section_id, fn($q) => $q->where('users.section_id', $section_id))
            ->when($sid, fn($q) => $q->where('users.session_id', $sid))
            ->orderBy('users.roll_number')->orderBy('users.name')->get();
    }

    static public function getMyStudent(int $parent_id)
    {
        $sid = self::resolveSessionFilter();
        return self::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->join('student_parent', 'student_parent.student_id', '=', 'users.id')
            ->where('student_parent.parent_id', $parent_id)
            ->where('users.user_type', 3)->where('users.is_delete', 0)
            ->when($sid, fn($q) => $q->where('users.session_id', $sid))
            ->orderByDesc('users.id')->limit(50)->get();
    }

    /**
     * All active students available to assign to a parent.
     * Used by ParentController when adding / searching students.
     */
    static public function getSearchStudent()
    {
        return self::select('id', 'name', 'last_name', 'admission_number', 'class_id', 'section_id', 'profile_pic')
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
    }

    // ── Parent ─────────────────────────────────────────────────────────
    static public function getParent()
    {
        return self::where('user_type', 4)->where('is_delete', 0)
            ->withCount('students')
            ->when(request('name'),          fn($q) => $q->where('name',          'like', '%'.request('name').'%'))
            ->when(request('mobile_number'), fn($q) => $q->where('mobile_number', 'like', '%'.request('mobile_number').'%'))
            ->when(request('email'),         fn($q) => $q->where('email',         'like', '%'.request('email').'%'))
            ->orderByDesc('id')->paginate(10);
    }

    static public function getParentListToStudent()
    {
        return self::where('user_type', 4)->where('is_delete', 0)->get();
    }

    // ── Accountant ─────────────────────────────────────────────────────
    static public function getAccountant()
    {
        return self::where('user_type', 5)->where('is_delete', 0)
            ->when(request('name'),  fn($q) => $q->where('name',  'like', '%'.request('name').'%'))
            ->when(request('email'), fn($q) => $q->where('email', 'like', '%'.request('email').'%'))
            ->orderByDesc('id')->paginate(10);
    }

    // ── General ────────────────────────────────────────────────────────
    static public function getUser(int $user_type)
    {
        return self::where('user_type', $user_type)->where('is_delete', 0)->get();
    }

    static public function SearchUser(string $search)
    {
        return self::where(fn($q) =>
            $q->where('name',      'like', '%'.$search.'%')
            ->orWhere('last_name', 'like', '%'.$search.'%')
        )->limit(10)->get();
    }

    // Kept for backward compat — no longer used for permission checks
    public function accessRole()
    {
        return $this->belongsTo(\App\Models\AccessRole::class, 'access_role_id');
    }

    public function getAttendance(int $studentId, ?int $classId, string $attendanceDate): ?StudentAttendanceModel
    {
        // Higher-Ed students have no class_id, so it may be null — in that case
        // match by student + date only (a student has one record per day).
        return StudentAttendanceModel::where('student_id', $studentId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->whereDate('attendance_date', $attendanceDate)
            ->first();
    }

    public function inheritedPermissions(): array
    {
        $permissions = $this->designationModel()?->permissions ?? [];

        if (! is_array($permissions)) {
            return [];
        }

        $permissions = array_is_list($permissions)
            ? array_values($permissions)
            : array_keys(array_filter($permissions));

        return array_values(array_intersect($permissions, array_keys(\App\Support\PermissionList::all())));
    }

    public function personalPermissions(): array
    {
        $permissions = $this->permissions ?? [];

        if (! is_array($permissions)) {
            return [];
        }

        $permissions = array_is_list($permissions)
            ? array_values($permissions)
            : array_keys(array_filter($permissions));

        return array_values(array_intersect($permissions, array_keys(\App\Support\PermissionList::all())));
    }

    public function effectivePermissions(): array
    {
        return array_values(array_unique([
            ...$this->inheritedPermissions(),
            ...$this->personalPermissions(),
        ]));
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->effectivePermissions(), true);
    }

    public function canAccess(string $key): bool
    {
        if ($this->user_type == 1) return true;
        return $this->hasPermission($key);
    }

    public function canAccessAny(array $keys): bool
    {
        if ($this->user_type == 1) return true;
        foreach ($keys as $key) {
            if ($this->hasPermission($key)) return true;
        }
        return false;
    }

    // ── Teacher scope helpers ────────────────────────────────────────

    /**
     * Sections this user is a CLASS TEACHER of.
     */
    public function classTeacherOf(): \Illuminate\Database\Eloquent\Collection
    {
        return \App\Models\AssignClassTeacherModel::where('teacher_id', $this->id)
            ->where('is_delete', 0)
            ->where('status', 0)
            ->get();
    }

    /**
     * TeacherScopeService bound to this user.
     * Usage: auth()->user()->teacherScope()->assignedSectionIds()
     */
    public function teacherScope(): \App\Services\TeacherScopeService
    {
        return app(\App\Services\TeacherScopeService::class)->for($this);
    }

    // Helpers
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isEditor(): bool { return in_array($this->role, ['admin', 'editor']); }
    public function isSchoolAdmin(): bool  { return $this->user_type === 1; }
    public function isEmployee(): bool    { return $this->user_type === 2; }
    public function isTeacher(): bool     { return $this->user_type === 2; } // Backward-compatible employee alias
    public function isStudent(): bool     { return $this->user_type === 3; }
    public function isParent(): bool      { return $this->user_type === 4; }

    /** True once the user has enrolled in and confirmed two-factor auth. */
    public function hasTwoFactorEnabled(): bool { return ! is_null($this->two_factor_confirmed_at); }
    public function isCmsUser(): bool     { return $this->user_type === 0; }

    /**
     * Override the password reset notification so the link points to the
     * correct tenant subdomain instead of the central domain.
     *
     * The reset URL must be on the tenant's own subdomain so that:
     *  - The tenancy middleware initialises the correct tenant context
     *  - The session is on the right domain
     */
    /**
     * Route FCM push notifications to this user's device token.
     * Laravel's notification system calls routeNotificationFor('fcm') automatically.
     * FcmChannel::send() silently skips when this returns null/empty.
     */
    public function routeNotificationForFcm(mixed $notification = null): ?string
    {
        return ! empty($this->fcm_token) ? $this->fcm_token : null;
    }

    /**
     * Route mail notifications. For a student account (used by the family after
     * the Parent → Student merge), fall back to the guardian's email when the
     * student has no email of their own, so absence / fee alerts still reach the
     * parent. All other roles use their own email as usual. The mail channel
     * silently skips when this returns null.
     */
    public function routeNotificationForMail(mixed $notification = null): array|string|null
    {
        if ((int) $this->user_type === 3) {
            return $this->email ?: ($this->guardian_email ?: null);
        }

        return $this->email ?: null;
    }

    public function sendPasswordResetNotification($token): void
    {
        $subdomain    = tenant('subdomain');
        $centralDomain = config('tenancy.central_domains')[0] ?? 'localhost';
        $scheme       = request()->getScheme();

        // Build the absolute tenant reset URL using our named route
        $resetUrl = $scheme . '://' . $subdomain . '.' . $centralDomain
            . '/reset-password/' . $token
            . '?email=' . urlencode($this->email);

        $this->notify(new \App\Notifications\TenantResetPasswordNotification($resetUrl));
    }
}
