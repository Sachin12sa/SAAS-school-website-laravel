<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use App\Traits\HasProfilePic;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, HasTenantScope, HasProfilePic;

    protected $fillable = [
        'tenant_id', 'name', 'email', 'password', 'role', 'avatar',
        'user_type',        // 0=cms, 1=admin, 2=teacher, 3=student, 4=parent, 5=accountant, 6=librarian
    'middle_name',      'last_name',
    'admission_number', 'roll_number',
    'class_id',         'section_id',       'session_id',
    'promotion_status',
    'gender',           'date_of_birth',
    'date_of_joining',  'admission_date',
    'mobile_number',    'blood_group',
    'height',           'weight',           'religion',
    'occupation',       'marital_status',
    'current_address',  'permanent_address',
    'qualification',    'work_experience',
    'profile_pic',      'status',           'is_delete',
    'parent_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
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

    /** Any user → Academic Session */
    public function academicSession()
    {
        return $this->belongsTo(\App\Models\AcademicSessionModel::class, 'session_id');
    }

    // ── Private session resolver ───────────────────────────────────────
    private static function resolveSessionFilter(): ?int
    {
        if (request('session_id')) return (int) request('session_id');
        return \App\Models\AcademicSessionModel::getCurrent()?->id;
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
    static public function getStudent()
    {
        $sid = self::resolveSessionFilter();
        return self::select(
                'users.*',
                'classes.name as class_name',
                'class_sections.name as section_name',
                'academic_sessions.name as session_name'
            )
            ->leftJoin('classes',           'classes.id',           '=', 'users.class_id')
            ->leftJoin('class_sections',    'class_sections.id',    '=', 'users.section_id')
            ->leftJoin('academic_sessions', 'academic_sessions.id', '=', 'users.session_id')
            ->where('users.user_type', 3)->where('users.is_delete', 0)
            ->when($sid,               fn($q) => $q->where('users.session_id', $sid))
            ->when(request('name'),    fn($q) => $q->where('users.name',             'like', '%'.request('name').'%'))
            ->when(request('email'),   fn($q) => $q->where('users.email',            'like', '%'.request('email').'%'))
            ->when(request('admission_number'), fn($q) => $q->where('users.admission_number', 'like', '%'.request('admission_number').'%'))
            ->when(request('class_id'),   fn($q) => $q->where('users.class_id',   request('class_id')))
            ->when(request('section_id'), fn($q) => $q->where('users.section_id', request('section_id')))
            ->orderByDesc('users.id')->paginate(10);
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

    static public function getStudentClass(int $class_id)
    {
        $sid = self::resolveSessionFilter();
        return self::select('users.id', 'users.name', 'users.last_name', 'users.roll_number', 'users.admission_number')
            ->where('users.user_type', 3)->where('users.class_id', $class_id)->where('users.is_delete', 0)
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

    // ── Parent ─────────────────────────────────────────────────────────
    static public function getParent()
    {
        return self::where('user_type', 4)->where('is_delete', 0)
            ->when(request('name'),          fn($q) => $q->where('name',          'like', '%'.request('name').'%'))
            ->when(request('mobile_number'), fn($q) => $q->where('mobile_number', 'like', '%'.request('mobile_number').'%'))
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

    // Helpers
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isEditor(): bool { return in_array($this->role, ['admin', 'editor']); }
    public function isSchoolAdmin(): bool  { return $this->user_type === 1; }
    public function isTeacher(): bool     { return $this->user_type === 2; }
    public function isStudent(): bool     { return $this->user_type === 3; }
    public function isParent(): bool      { return $this->user_type === 4; }
    public function isAccountant(): bool  { return $this->user_type === 5; }
    public function isLibrarian(): bool   { return $this->user_type === 6; }
    public function isCmsUser(): bool     { return $this->user_type === 0; }

    /**
     * Override the password reset notification so the link points to the
     * correct tenant subdomain instead of the central domain.
     *
     * The reset URL must be on the tenant's own subdomain so that:
     *  - The tenancy middleware initialises the correct tenant context
     *  - The session is on the right domain
     */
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