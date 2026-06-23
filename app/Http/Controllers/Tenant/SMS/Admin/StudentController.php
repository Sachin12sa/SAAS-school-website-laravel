<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Helpers\AdmissionNumber;
use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Models\BookIssue;
use App\Models\BusAllotment;
use App\Models\CertificateTemplate;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HostelAllotment;
use App\Models\HomeworkModel;
use App\Models\HomeworkSubmitModel;
use App\Models\IdCardTemplate;
use App\Models\StudentAttendanceModel;
use App\Models\StudentCategory;
use App\Models\StudentFee;
use App\Models\StudentPromotionModel;
use App\Models\User;
use App\Services\StudentIdentityCodeService;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    use Exportable;

    // ── List ────────────────────────────────────────────────────────
    public function index()
    {
        $user = auth()->user();

        // Employee (user_type=2): scope to assigned sections only
        if ($user->user_type === 2) {
            $scope = $user->teacherScope();
            $sectionIds = $scope->assignedSectionIds();
            $classIds = $scope->assignedClassIds();

            $getRecord = User::getStudent(
                sectionIds: $sectionIds,
                classIds: $classIds,
            );

            // Only show classes the employee is assigned to in the filter dropdown
            $getClass = ClassModel::whereIn('id', $classIds)->orderBy('name')->get();
        } else {
            // Admin — full access
            $getRecord = User::getStudent();
            $getClass = ClassModel::getClass();
        }

        $heEnabled = tenant()->hasFeature('higher_education');

        return view('tenant.sms.admin.students.index', [
            'getRecord'           => $getRecord,
            'getClass'            => $getClass,
            'getCurrentSession'   => AcademicSessionModel::getCurrent(),
            'getSessions'         => AcademicSessionModel::getAll(),
            'idCardTemplates'     => IdCardTemplate::getForUser('student'),
            'certificateTemplates'=> CertificateTemplate::getActive('student'),
            // HE data — only when feature is enabled for this school
            'programs'            => $heEnabled ? Program::getActive() : collect(),
            'batches'             => ($heEnabled && request('program_id'))
                ? Batch::forProgram(request('program_id'))
                : collect(),
        ]);
    }

    public function show($id)
    {
        $student = $this->findOrFail($id)->load(['parents.students.section', 'parents.students.academicSession', 'tenant']);
        $student->loadMissing(['section', 'academicSession']);
        $activeBusAllotment = Schema::hasTable('bus_allotments')
            ? BusAllotment::with(['bus', 'route', 'stop'])
                ->where('student_id', $student->id)
                ->active()
                ->latest()
                ->first()
            : null;
        $activeHostelAllotment = Schema::hasTable('hostel_allotments')
            ? HostelAllotment::with(['hostel', 'room'])
                ->where('student_id', $student->id)
                ->where('status', 'Active')
                ->latest()
                ->first()
            : null;
        $attendanceSummary = Schema::hasTable('student_attendances')
            ? StudentAttendanceModel::where('student_id', $student->id)
                ->selectRaw('attendance_type, COUNT(*) as total')
                ->groupBy('attendance_type')
                ->pluck('total', 'attendance_type')
            : collect();
        $recentAttendance = Schema::hasTable('student_attendances')
            ? StudentAttendanceModel::where('student_id', $student->id)
                ->orderByDesc('attendance_date')
                ->limit(8)
                ->get()
            : collect();
        $submittedTaskIds = Schema::hasTable('homework_submits')
            ? HomeworkSubmitModel::where('student_id', $student->id)->pluck('homework_id')->all()
            : [];
        $homeworkItems = $this->studentTasks($student, 'homework');
        $assignmentItems = $this->studentTasks($student, 'assignment');
        $libraryIssues = Schema::hasTable('book_issues')
            ? BookIssue::with('book')
                ->where('member_id', $student->id)
                ->where('is_delete', 0)
                ->orderByDesc('issue_date')
                ->limit(8)
                ->get()
            : collect();
        $promotionRecords = Schema::hasTable('student_promotions')
            ? StudentPromotionModel::with(['fromClass', 'toClass', 'fromSession', 'toSession'])
                ->where(function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->orWhere('new_student_id', $student->id);
                })
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();
        $allFeeRecords = Schema::hasTable('student_fees')
            ? StudentFee::with(['feeType', 'payments.collector'])
                ->where('student_id', $student->id)
                ->where('is_delete', 0)
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('due_date')
                ->get()
            : collect();
        $feeRecords = $allFeeRecords->take(12);
        $feeSummary = [
            'total' => (float) $allFeeRecords->sum('final_amount'),
            'paid' => (float) $allFeeRecords->sum('paid_amount'),
            'pending' => (float) $allFeeRecords->sum(fn ($fee) => max(0, (float) $fee->final_amount - (float) $fee->paid_amount)),
            'overdue' => $allFeeRecords->filter->is_overdue->count(),
        ];
        // Flat list of individual payments (for the Payment Receipts section).
        $payments = $allFeeRecords->flatMap(function ($fee) {
            return $fee->payments->map(function ($payment) use ($fee) {
                $payment->setRelation('studentFee', $fee);   // keeps feeType available for display
                return $payment;
            });
        })->sortByDesc('payment_date')->values()->take(20);
        $notifications = Schema::hasTable('notifications')
            ? $student->notifications()->latest()->limit(8)->get()
            : collect();
        $siblings = $student->parents
            ->flatMap(fn ($parent) => $parent->students)
            ->where('id', '!=', $student->id)
            ->unique('id')
            ->values();
        $siblingClassNames = $siblings->pluck('class_id')->filter()->unique()->isNotEmpty()
            ? ClassModel::whereIn('id', $siblings->pluck('class_id')->filter()->unique())->pluck('name', 'id')
            : collect();

        $remarks = Schema::hasTable('people_remarks')
            ? \App\Models\PeopleRemark::with('author:id,name,last_name')
                ->where('user_id', $student->id)
                ->orderByDesc('id')
                ->get()
            : collect();

        // Higher-Ed: a student is "HE" when they have a program enrollment. Load it
        // (program/batch/section + current level + symbol) so the view can show
        // program data instead of the empty K-12 class/section/roll fields.
        $heEnrollment = null;
        $heCurrentLevel = null;
        if (Schema::hasTable('program_enrollments')) {
            $heEnrollment = ProgramEnrollment::with(['program', 'batch', 'heSection', 'levelEnrollments.level'])
                ->where('student_id', $student->id)
                ->orderByRaw("FIELD(status, 'active') DESC")
                ->orderByDesc('id')
                ->first();

            if ($heEnrollment) {
                $heCurrentLevel = $heEnrollment->levelEnrollments->sortByDesc('id')->firstWhere('status', 'enrolled')
                    ?? $heEnrollment->levelEnrollments->sortByDesc('id')->first();
            }
        }
        $isHE = (bool) $heEnrollment;

        return view('tenant.sms.admin.students.show', [
            'student' => $student,
            'isHE' => $isHE,
            'heEnrollment' => $heEnrollment,
            'heCurrentLevel' => $heCurrentLevel,
            'remarks' => $remarks,
            'className' => ClassModel::where('id', $student->class_id)->value('name'),
            'sectionName' => ClassSectionModel::where('id', $student->section_id)->value('name'),
            'categoryName' => StudentCategory::where('id', $student->category_id)->value('name'),
            'activeBusAllotment' => $activeBusAllotment,
            'activeHostelAllotment' => $activeHostelAllotment,
            'attendanceSummary' => $attendanceSummary,
            'recentAttendance' => $recentAttendance,
            'homeworkItems' => $homeworkItems,
            'assignmentItems' => $assignmentItems,
            'submittedTaskIds' => $submittedTaskIds,
            'libraryIssues' => $libraryIssues,
            'promotionRecords' => $promotionRecords,
            'feeRecords' => $feeRecords,
            'feeSummary' => $feeSummary,
            'payments' => $payments,
            'siblings' => $siblings,
            'siblingClassNames' => $siblingClassNames,
            'idCardTemplates' => IdCardTemplate::getForUser('student'),
            'certificateTemplates' => CertificateTemplate::getActive('student'),
            'notifications' => $notifications,
        ]);
    }

    public function identityQr($id, StudentIdentityCodeService $codes)
    {
        $student = $this->findOrFail($id);

        return response($codes->qrSvg($student), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function identityBarcode($id, StudentIdentityCodeService $codes)
    {
        $student = $this->findOrFail($id);

        return response($codes->barcodeSvg($student), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Reset-only password: generate a new password, save it (hashed) and return
     * it once for the admin to share. Nothing recoverable is stored. Permission
     * is enforced by the can_access:student_reset_password route middleware.
     */
    public function resetPassword($id)
    {
        $student = $this->findOrFail($id);

        $newPassword = Str::password(10, true, true, false, false);
        $student->password = Hash::make($newPassword);
        $student->must_change_password = true; // force change of this temp password
        $student->save();

        // Force re-login everywhere (mobile tokens) with the new password.
        if (method_exists($student, 'tokens')) {
            $student->tokens()->delete();
        }

        return response()->json([
            'success'  => true,
            'name'     => trim($student->name.' '.($student->last_name ?? '')),
            'username' => $student->username,
            'password' => $newPassword,
        ]);
    }

    // ── Create form ─────────────────────────────────────────────────
    public function create()
    {
        $heEnabled = tenant()->hasFeature('higher_education');

        return view('tenant.sms.admin.students.create', [
            'suggestedId'              => AdmissionNumber::generateAdmissionNumber(tenant('id')),
            'getClass'                 => ClassModel::getClass(),
            'getSessions'              => AcademicSessionModel::getAll(),
            'getCurrentSession'        => AcademicSessionModel::getCurrent(),
            'getParent'                => User::getParentListToStudent(),
            'getCategories'            => StudentCategory::orderBy('name')->get(),
            'suggestedUsername'        => User::generateUsername(tenant('subdomain'), 's'),
            'suggestedParentUsername'  => User::generateUsername(tenant('subdomain'), 'p'),
            'recentUsernames'          => User::where('user_type', 3)
                ->where('is_delete', 0)
                ->whereNotNull('username')
                ->orderByDesc('id')
                ->limit(6)
                ->pluck('username'),
            // Pass HE flag + programs when module is enabled for this school
            'heEnabled'                => $heEnabled,
            'programs'                 => $heEnabled ? Program::getActive() : collect(),
        ]);
    }

    // ── Get roll number (AJAX) ───────────────────────────────────────
    public function getRollNumber(Request $request)
    {
        // Audit S1 FIX: validate class_id belongs to current tenant
        $request->validate([
            'class_id' => ['required', 'integer',
                Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
        ]);

        $last = User::where('class_id', $request->class_id)
            ->where('user_type', 3)
            ->whereNotNull('roll_number')
            ->orderByDesc('id')
            ->value('roll_number');

        $next = $last ? ((int) $last + 1) : 1;

        return response()->json([
            'roll_number' => str_pad($next, 2, '0', STR_PAD_LEFT),
        ]);
    }

    // ── Get sections by class (AJAX) ─────────────────────────────────
    public function getSections(Request $request)
    {
        // Audit S2 FIX: validate class_id belongs to current tenant
        $request->validate([
            'class_id' => ['required', 'integer',
                Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
        ]);

        $sections = ClassSectionModel::where('class_id', $request->class_id)
            ->where('is_delete', 0)
            ->get(['id', 'name']);

        return response()->json($sections);
    }

    // ── Store ────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $tenantId   = tenant('id');
        $isHigherEd = $request->input('student_type') === 'higher_ed';

        $request->validate([
            'name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'admission_number' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'admission_number')->where('tenant_id', $tenantId),
            ],
            'roll_number' => 'nullable|string|max:50',
            'class_id'   => $isHigherEd ? 'nullable|integer|exists:classes,id' : 'required|integer|exists:classes,id',
            'section_id' => 'nullable|integer|exists:class_sections,id',
            'program_id' => $isHigherEd ? 'required|exists:programs,id' : 'nullable',
            'batch_id'   => $isHigherEd ? 'required|exists:batches,id'  : 'nullable',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date',
            'admission_date' => 'required|date',
            'email' => [
                'nullable', 'email',
                // Audit S7 FIX: email must be unique per TENANT (not per session)
                // Original constraint allowed same email in different sessions — wrong
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->whereNotNull('email'),
            ],
            'username' => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId),
            ],
            // Optional: blank → auto-generated per School Settings → admission_default_password.
            // When the admin DOES type one, enforce the central strong-password policy (P2.2).
            'password' => ['nullable', \Illuminate\Validation\Rules\Password::defaults()],
            'status' => 'required|in:0,1',
            // Audit S6 FIX: raised from 2MB to 8MB to match system-wide setting
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group' => 'nullable|string|max:10',
            'religion' => 'nullable|string|max:50',
            'height' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'category_id'        => 'nullable|integer',
            // Service allocation (can be set at admission time)
            'transport_mode'     => 'nullable|in:bus,walking,dropped_by_parent,personal_vehicle,other',
            'accommodation_type' => 'nullable|in:hostel,day_scholar,boarding,other',
            'coaching_center'    => 'nullable|in:none,school_coaching,external',
            'canteen_enrolled'   => 'nullable|boolean',
            'remarks'            => 'nullable|string|max:1000',
            'perm_province' => 'nullable|string|max:100',
            'perm_district' => 'nullable|string|max:100',
            'perm_municipality' => 'nullable|string|max:150',
            'perm_address' => 'nullable|string|max:255',
            'temp_province' => 'nullable|string|max:100',
            'temp_district' => 'nullable|string|max:100',
            'temp_municipality' => 'nullable|string|max:150',
            'temp_address' => 'nullable|string|max:255',
            // Guardian / parent contact (merged onto the student record)
            'father_name'       => 'nullable|string|max:150',
            'mother_name'       => 'nullable|string|max:150',
            'guardian_name'     => 'nullable|string|max:150',
            'guardian_relation' => 'nullable|string|max:50',
            'guardian_phone'    => 'nullable|string|min:7|max:20',
            'guardian_email'    => 'nullable|email|max:150',
        ]);

        $student = new User;
        $student->tenant_id        = $tenantId;
        $student->user_type        = 3;
        $student->name             = trim($request->name);
        $student->middle_name      = trim($request->middle_name)       ?: null;
        $student->last_name        = trim($request->last_name);
        $student->admission_number = trim($request->admission_number);
        $student->roll_number      = $request->filled('roll_number')   ? trim($request->roll_number) : null;
        $student->class_id         = $request->class_id;
        $student->section_id       = $request->section_id              ?: null;
        $student->session_id       = $request->session_id              ?: AcademicSessionModel::getCurrent()?->id;
        $student->gender           = $request->gender;
        $student->date_of_birth    = $request->date_of_birth;
        $student->admission_date   = $request->filled('admission_date') ? $request->admission_date : null;
        $student->blood_group      = trim($request->blood_group)       ?: null;
        $student->mobile_number    = trim($request->mobile_number)     ?: null;
        $student->religion         = trim($request->religion)          ?: null;
        $student->height           = trim($request->height)            ?: null;
        $student->weight           = trim($request->weight)            ?: null;
        $student->status           = $request->status;
        $student->email            = $request->filled('email')         ? trim($request->email) : null;
        $student->username         = trim($request->username)          ?: User::generateUsername(tenant('subdomain'), 's');
        // Admission password: use the admin's value, else auto-generate per
        // School Settings → admission_default_password (surfaced once after save).
        $generatedPassword = null;
        if ($request->filled('password')) {
            $plainPassword = $request->password;
        } else {
            $plainPassword = app(\App\Services\Admission\AdmissionPassword::class)
                ->generate($request->date_of_birth, $request->mobile_number ?: $request->guardian_phone);
            $generatedPassword = $plainPassword;
        }
        $student->password         = Hash::make($plainPassword);
        $student->profile_pic      = $this->uploadPic($request, null, $tenantId);
        $student->category_id      = $request->category_id             ?: null;
        $student->perm_province    = trim($request->perm_province)     ?: null;
        $student->perm_district    = trim($request->perm_district)     ?: null;
        $student->perm_municipality= trim($request->perm_municipality) ?: null;
        $student->perm_address     = trim($request->perm_address)      ?: null;
        $student->temp_province    = trim($request->temp_province)     ?: null;
        $student->temp_district    = trim($request->temp_district)     ?: null;
        $student->temp_municipality= trim($request->temp_municipality) ?: null;
        $student->temp_address     = trim($request->temp_address)      ?: null;
        // TODO: prev_school_name[], prev_school_level[] etc. collected in form but need a
        //       student_previous_schools pivot table to persist. Skipping silently for now.

        // Service allocation set at admission time
        $student->transport_mode     = $request->transport_mode     ?: null;
        $student->accommodation_type = $request->accommodation_type ?: null;
        $student->coaching_center    = $request->coaching_center    ?: null;
        $student->canteen_enrolled   = $request->boolean('canteen_enrolled', false);
        $student->remarks            = $request->remarks            ?: null;
        // Guardian / parent contact (merged onto the student record)
        $student->father_name        = trim($request->father_name)       ?: null;
        $student->mother_name        = trim($request->mother_name)       ?: null;
        $student->guardian_name      = trim($request->guardian_name)     ?: null;
        $student->guardian_relation  = trim($request->guardian_relation) ?: null;
        $student->guardian_phone     = trim($request->guardian_phone)    ?: null;
        $student->guardian_email     = trim($request->guardian_email)    ?: null;
        $student->must_change_password = true; // admin-set password — force change on first login
        $student->save();

        if (! empty($request->user_id)) {
            $student->parents()->sync($request->user_id);
        }

        // Audit S11 FIX: save previous school history (was silently dropped with a TODO comment)
        $prevNames = $request->input('prev_school_name', []);
        if (! empty($prevNames)) {
            $previousSchools = [];
            foreach ($prevNames as $i => $schoolName) {
                if (empty(trim($schoolName))) continue;
                $previousSchools[] = [
                    'tenant_id'     => $tenantId,
                    'student_id'    => $student->id,
                    'school_name'   => trim($schoolName),
                    'level'         => $request->input("prev_school_level.{$i}") ?: null,
                    'board'         => $request->input("prev_school_board.{$i}") ?: null,
                    'school_type'   => $request->input("prev_school_type.{$i}") ?: null,
                    'symbol_number' => $request->input("prev_school_symbol.{$i}") ?: null,
                    'pass_year'     => $request->input("prev_school_year.{$i}") ?: null,
                    'percentage'    => $request->input("prev_school_pct.{$i}") ?: null,
                    'sort_order'    => $i,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
            }
            if (! empty($previousSchools)) {
                \Illuminate\Support\Facades\DB::table('student_previous_schools')->insert($previousSchools);
            }
        }

        // Higher Ed: auto-create program enrollment + first level enrollment
        if ($isHigherEd && $request->filled('program_id') && $request->filled('batch_id')) {
            $enrollment = ProgramEnrollment::create([
                'student_id'        => $student->id,
                'program_id'        => $request->program_id,
                'batch_id'          => $request->batch_id,
                'enrollment_number' => $request->admission_number,
                'enrollment_date'   => $request->admission_date,
                'status'            => 'active',
                'created_by'        => auth()->id(),
            ]);

            $firstLevel = ProgramLevel::where('program_id', $request->program_id)
                ->orderBy('level_number')
                ->first();

            if ($firstLevel) {
                LevelEnrollment::create([
                    'program_enrollment_id' => $enrollment->id,
                    'program_level_id'      => $firstLevel->id,
                    'status'                => 'enrolled',
                    'created_by'            => auth()->id(),
                ]);
            }
        }

        $redirect = redirect()->route('admin.students.index')
            ->with('success', 'Student successfully added.');

        // Surface an auto-generated password once so the admin can hand it over.
        if ($generatedPassword !== null) {
            $redirect->with('generated_password', $generatedPassword)
                     ->with('generated_password_login', $student->admission_number ?: $student->username);
        }

        return $redirect;
    }

    // ── Edit form ────────────────────────────────────────────────────
    public function edit($id)
    {
        $student = $this->findOrFail($id);

        // Higher-Ed student = has a program enrollment (no K-12 class). The edit
        // form then treats class / admission number as optional and points
        // programme/batch/section editing to the Enrollments section.
        $heEnrollment = ProgramEnrollment::with(['program', 'batch', 'heSection'])
            ->where('student_id', $student->id)->orderByDesc('id')->first();
        $isHE = ! $student->class_id && $heEnrollment !== null;

        return view('tenant.sms.admin.students.edit', [
            'getRecord' => $student,
            'isHE' => $isHE,
            'heEnrollment' => $heEnrollment,
            'getClass' => ClassModel::getClass(),
            'getSessions' => AcademicSessionModel::getAll(),
            'getParent' => User::getParentListToStudent(),
            'selectedParents' => $student->parents->pluck('id')->toArray(),
            'getCategories' => StudentCategory::orderBy('name')->get(),
            'suggestedUsername' => $student->username ?: User::generateUsername(tenant('subdomain'), 's'),
            'suggestedParentUsername' => User::generateUsername(tenant('subdomain'), 'p'),
            'recentUsernames' => User::where('user_type', 3)
                ->where('is_delete', 0)
                ->whereNotNull('username')
                ->where('id', '!=', $student->id)
                ->orderByDesc('id')
                ->limit(6)
                ->pluck('username'),
            'getSections' => $student->class_id
                ? ClassSectionModel::getSectionsByClass($student->class_id)
                : collect(),
        ]);
    }

    // ── Update ───────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $student = $this->findOrFail($id);

        // Higher-Ed students have no K-12 class/admission number (their placement
        // lives in the program enrollment), so those fields aren't required here.
        $isHE = ! $student->class_id && ProgramEnrollment::where('student_id', $id)->exists();

        $request->validate([
            'name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'admission_number' => [
                Rule::requiredIf(! $isHE), 'nullable', 'string', 'max:50',
                Rule::unique('users', 'admission_number')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            'roll_number' => 'nullable|string|max:50',
            'class_id' => [Rule::requiredIf(! $isHE), 'nullable', 'integer', 'exists:classes,id'],
            'section_id' => 'nullable|integer|exists:class_sections,id',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date',
            'admission_date' => [Rule::requiredIf(! $isHE), 'nullable', 'date'],
            'email' => [
                'nullable', 'email',
                // Audit S7 FIX: unique per tenant, not per session
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id)
                    ->whereNotNull('email'),
            ],
            'username' => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            // Central strong-password policy (P2.2) — only when admin sets a new one
            'password' => ['nullable', \Illuminate\Validation\Rules\Password::defaults()],
            'status' => 'required|in:0,1',
            // Audit S6 FIX: 8MB
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group' => 'nullable|string|max:10',
            'religion' => 'nullable|string|max:50',
            'height' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'category_id'        => 'nullable|integer',
            'transport_mode'     => 'nullable|in:bus,walking,dropped_by_parent,personal_vehicle,other',
            'accommodation_type' => 'nullable|in:hostel,day_scholar,boarding,other',
            'coaching_center'    => 'nullable|in:none,school_coaching,external',
            'canteen_enrolled'   => 'nullable|boolean',
            'remarks'            => 'nullable|string|max:1000',
            'perm_province' => 'nullable|string|max:100',
            'perm_district' => 'nullable|string|max:100',
            'perm_municipality' => 'nullable|string|max:150',
            'perm_address' => 'nullable|string|max:255',
            'temp_province' => 'nullable|string|max:100',
            'temp_district' => 'nullable|string|max:100',
            'temp_municipality' => 'nullable|string|max:150',
            'temp_address' => 'nullable|string|max:255',
            // Guardian / parent contact (merged onto the student record)
            'father_name'       => 'nullable|string|max:150',
            'mother_name'       => 'nullable|string|max:150',
            'guardian_name'     => 'nullable|string|max:150',
            'guardian_relation' => 'nullable|string|max:50',
            'guardian_phone'    => 'nullable|string|min:7|max:20',
            'guardian_email'    => 'nullable|email|max:150',
        ]);

        $student->name             = trim($request->name);
        $student->middle_name      = trim($request->middle_name)      ?: null;
        $student->last_name        = trim($request->last_name);
        $student->admission_number = $request->filled('admission_number') ? trim($request->admission_number) : null; // unique col — null, not ''
        $student->roll_number      = $request->filled('roll_number')  ? trim($request->roll_number) : null; // INT col — never pass ''
        $student->class_id         = $request->filled('class_id')     ? (int) $request->class_id : null;     // null for Higher-Ed students
        $student->section_id       = $request->section_id             ?: null;
        $student->session_id       = $request->session_id             ?: $student->session_id;
        $student->gender           = $request->gender;
        $student->date_of_birth    = $request->date_of_birth;
        $student->admission_date   = $request->filled('admission_date') ? $request->admission_date : null;
        $student->blood_group      = trim($request->blood_group)      ?: null;
        $student->mobile_number    = trim($request->mobile_number)    ?: null;
        $student->religion         = trim($request->religion)         ?: null;
        $student->height           = trim($request->height)           ?: null;
        $student->weight           = trim($request->weight)           ?: null;
        $student->status           = $request->status;
        $student->email            = $request->filled('email')        ? trim($request->email) : null;
        $student->username         = trim($request->username)         ?: $student->username;
        $student->category_id      = $request->category_id            ?: null;
        $student->perm_province    = trim($request->perm_province)    ?: null;
        $student->perm_district    = trim($request->perm_district)    ?: null;
        $student->perm_municipality= trim($request->perm_municipality)?: null;
        $student->perm_address     = trim($request->perm_address)     ?: null;
        $student->temp_province    = trim($request->temp_province)    ?: null;
        $student->temp_district    = trim($request->temp_district)    ?: null;
        $student->temp_municipality= trim($request->temp_municipality)?: null;
        $student->temp_address     = trim($request->temp_address)     ?: null;
        $student->transport_mode     = $request->transport_mode     ?: null;
        $student->accommodation_type = $request->accommodation_type ?: null;
        $student->coaching_center    = $request->coaching_center    ?: null;
        $student->canteen_enrolled   = $request->boolean('canteen_enrolled', false);
        $student->remarks            = $request->remarks            ?: null;
        // Guardian / parent contact (merged onto the student record)
        $student->father_name        = trim($request->father_name)       ?: null;
        $student->mother_name        = trim($request->mother_name)       ?: null;
        $student->guardian_name      = trim($request->guardian_name)     ?: null;
        $student->guardian_relation  = trim($request->guardian_relation) ?: null;
        $student->guardian_phone     = trim($request->guardian_phone)    ?: null;
        $student->guardian_email     = trim($request->guardian_email)    ?: null;

        if ($request->filled('password')) {
            $student->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $student->profile_pic, $tenantId);
        if ($newPic) {
            $student->profile_pic = $newPic;
        }

        $student->save();
        // Only re-sync legacy parent-account links when the form explicitly posts
        // them. Guardian contact now lives on the student record above and the edit
        // form no longer ships a parent picker, so guard against wiping existing
        // pivot links on every save.
        if ($request->has('user_id')) {
            $student->parents()->sync($request->user_id ?? []);
        }

        // Audit S11 FIX: save/replace previous school history on update
        $prevNames = $request->input('prev_school_name', []);
        if ($request->has('prev_school_name')) {
            \Illuminate\Support\Facades\DB::table('student_previous_schools')
                ->where('student_id', $student->id)
                ->where('tenant_id', $tenantId)
                ->delete();

            $previousSchools = [];
            foreach ($prevNames as $i => $schoolName) {
                if (empty(trim($schoolName))) continue;
                $previousSchools[] = [
                    'tenant_id'     => $tenantId,
                    'student_id'    => $student->id,
                    'school_name'   => trim($schoolName),
                    'level'         => $request->input("prev_school_level.{$i}") ?: null,
                    'board'         => $request->input("prev_school_board.{$i}") ?: null,
                    'school_type'   => $request->input("prev_school_type.{$i}") ?: null,
                    'symbol_number' => $request->input("prev_school_symbol.{$i}") ?: null,
                    'pass_year'     => $request->input("prev_school_year.{$i}") ?: null,
                    'percentage'    => $request->input("prev_school_pct.{$i}") ?: null,
                    'sort_order'    => $i,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
            }
            if (! empty($previousSchools)) {
                \Illuminate\Support\Facades\DB::table('student_previous_schools')->insert($previousSchools);
            }
        }

        return redirect()->route('admin.students.index')
            ->with('success', 'Student successfully updated.');
    }

    // ── Destroy (soft delete) ────────────────────────────────────────
    /** Toggle the student's account status (Enabled/Disabled). Disabling revokes logins. */
    public function toggleStatus($id)
    {
        $student = $this->findOrFail($id);
        $student->status = $student->status ? 0 : 1;
        $student->save();

        if ((int) $student->status === 0) {
            $student->tokens()->delete();
            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $student->id)->delete();
            }
        }

        return response()->json([
            'ok'     => true,
            'value'  => (int) $student->status,
            'label'  => $student->status ? 'Enabled' : 'Disabled',
            'message' => 'Student '.($student->status ? 'enabled.' : 'disabled — login blocked.'),
        ]);
    }

    /** Toggle whether this student's results show on the public exam-results portal. */
    public function toggleResult($id)
    {
        $student = $this->findOrFail($id);
        $student->result_status = ($student->result_status ?? 1) ? 0 : 1;
        $student->save();

        return response()->json([
            'ok'     => true,
            'value'  => (int) $student->result_status,
            'label'  => $student->result_status ? 'Result Enabled' : 'Result Disabled',
            'message' => 'Results '.($student->result_status ? 'enabled' : 'hidden').' for this student.',
        ]);
    }

    public function destroy($id)
    {
        $student = $this->findOrFail($id);

        // Audit S10 FIX: warn about unpaid fees before soft-delete
        // Student records are kept (is_delete=1) but fees remain outstanding
        $unpaidFees = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('student_fees')) {
            $unpaidFees = \App\Models\StudentFee::where('student_id', $student->id)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->where('is_delete', 0)
                ->count();
        }

        $student->update(['is_delete' => 1]);

        $msg = 'Student deleted (soft delete — records retained).';
        if ($unpaidFees > 0) {
            $msg .= " ⚠ Note: this student had {$unpaidFees} unpaid fee record(s). Finance records are preserved.";
        }

        return redirect()->route('admin.students.index')->with('success', $msg);
    }

    // ── Search parent (AJAX — used in create/edit form) ──────────────
    public function searchParent(Request $request)
    {
        $results = User::where('user_type', 4)
            ->where('is_delete', 0)
            ->where(fn ($q) => $q
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('last_name', 'like', '%'.$request->search.'%')
                ->orWhere('mobile_number', 'like', '%'.$request->search.'%')
            )
            ->limit(20)
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'text' => $u->name.' '.$u->last_name,
                'email' => $u->email,
                'phone' => $u->mobile_number,
            ]);

        return response()->json(['results' => $results]);
    }

    // ── Search sibling (AJAX — used in create/edit form) ─────────────
    public function searchSibling(Request $request)
    {
        $q = $request->search;
        $excludeId = (int) $request->exclude; // exclude the current student being edited

        $results = User::select('users.id', 'users.name', 'users.last_name', 'users.admission_number',
            'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes', 'classes.id', '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->where('users.user_type', 3)
            ->where('users.is_delete', 0)
            ->when($excludeId, fn ($query) => $query->where('users.id', '!=', $excludeId))
            ->where(fn ($query) => $query
            ->where('users.name', 'like', "%{$q}%")
            ->orWhere('users.last_name', 'like', "%{$q}%")
            ->orWhere('users.admission_number', 'like', "%{$q}%")
            ->orWhere('users.username', 'like', "%{$q}%")
            )
            ->limit(15)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => trim($s->name.' '.$s->last_name),
                'class' => $s->class_name ?? '—',
                'section' => $s->section_name ?? '',
                'adm' => $s->admission_number,
            ]);

        return response()->json(['results' => $results]);
    }

    // ── Service Allocation ───────────────────────────────────────────
    public function servicesPage(Request $request)
    {
        $user = auth()->user();

        // Audit S3 FIX: teachers can only see their assigned classes
        if ((int) $user->user_type === 2) {
            $scope    = $user->teacherScope();
            $classIds = $scope->assignedClassIds();
            $getClass = ClassModel::whereIn('id', $classIds)->orderBy('name')->get();
        } else {
            $getClass = ClassModel::getClass();
            $classIds = null; // null = no restriction
        }

        $classMap = ClassModel::pluck('name', 'id');

        // When launched from the student list "Service Allocation" bulk action,
        // the selected student ids arrive as ?ids=1,2,3 — scope the page to just those.
        $selectedIds = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->when($classIds !== null, fn ($q) => $q->whereIn('class_id', $classIds))
            ->when($selectedIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $selectedIds))
            ->when($request->class_id, fn ($q) => $q->where('class_id', $request->class_id))
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'class_id', 'section_id', 'admission_number', 'transport_mode', 'accommodation_type', 'coaching_center', 'canteen_enrolled']);

        return view('tenant.sms.admin.students.services', [
            'students'       => $students,
            'getClass'       => $getClass,
            'classMap'       => $classMap,
            'selectionCount' => $selectedIds->count(),
        ]);
    }

    public function saveServices(Request $request)
    {
        $request->validate([
            'services' => 'required|array',
            'services.*.id' => 'required|integer|exists:users,id',
            'services.*.transport_mode'     => 'nullable|in:bus,walking,dropped_by_parent,personal_vehicle,other',
            'services.*.accommodation_type' => 'nullable|in:hostel,day_scholar,boarding,other',
            'services.*.coaching_center'    => 'nullable|in:none,school_coaching,external',
            'services.*.canteen_enrolled'   => 'nullable|boolean',
        ]);

        $tenantId = tenant('id');
        $updated = 0;

        foreach ($request->services as $row) {
            $affected = User::where('id', $row['id'])
                ->where('tenant_id', $tenantId)
                ->where('user_type', 3)
                ->update([
                    'transport_mode'     => $row['transport_mode']     ?? null,
                    'accommodation_type' => $row['accommodation_type'] ?? null,
                    'coaching_center'    => $row['coaching_center']    ?? null,
                    'canteen_enrolled'   => isset($row['canteen_enrolled']) ? (bool) $row['canteen_enrolled'] : false,
                ]);
            $updated += $affected;
        }

        return response()->json(['success' => true, 'message' => "{$updated} student record(s) updated."]);
    }

    // ── Exportable trait implementation ──────────────────────────────

    /**
     * Block export entirely for teachers (user_type=2, non-principal).
     * Even if they craft the export URL manually, they get a 403.
     */
    protected function beforeExport(): void
    {
        $user = auth()->user();
        if ((int) ($user?->user_type) === 2) {
            $designation = \Illuminate\Support\Str::of($user?->getAttribute('designation') ?? '')
                ->lower()->replace(['-', ' '], '_')->toString();
            $isPrincipal = in_array($designation, ['principal', 'vice_principal', 'principle', 'vice_principle'], true);
            if (! $isPrincipal) {
                abort(403, 'Teachers are not permitted to export student data.');
            }
        }
    }

    protected function getExportData(array $ids = [])
    {
        // Audit S8 FIX: was ->get() loading ALL students into memory at once.
        // For 1000+ students this causes OOM. Use a scoped query instead.
        $query = User::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name',
                              'academic_sessions.name as session_name', 'student_categories.name as category_name')
            ->leftJoin('classes',             'classes.id',             '=', 'users.class_id')
            ->leftJoin('class_sections',      'class_sections.id',      '=', 'users.section_id')
            ->leftJoin('academic_sessions',   'academic_sessions.id',   '=', 'users.session_id')
            ->leftJoin('student_categories',  'student_categories.id',  '=', 'users.category_id')
            ->where('users.user_type', 3)
            ->where('users.is_delete', 0)
            ->orderByDesc('users.id');

        // If specific IDs were selected, filter to only those
        if (! empty($ids)) {
            $query->whereIn('users.id', array_map('intval', $ids));
        }

        return $query->get()->map(fn ($s) => [
            $s->admission_number                 ?? '—',
            trim(($s->name ?? '').' '.($s->middle_name ?? '').' '.($s->last_name ?? '')),
            $s->class_name                       ?? '—',
            $s->section_name                     ?? '—',
            $s->roll_number                      ?? '—',
            $s->session_name                     ?? '—',
            $s->category_name                    ?? '—',
            $s->gender                           ?? '—',
            $s->date_of_birth                    ?? '—',
            $s->blood_group                      ?? '—',
            $s->religion                         ?? '—',
            $s->mobile_number                    ?? '—',
            $s->email                            ?? '—',
            $s->username                         ?? '—',
            $s->perm_province                    ?? '—',
            $s->perm_district                    ?? '—',
            $s->perm_municipality                ?? '—',
            $s->perm_address                     ?? '—',
            $s->temp_address                     ?? '—',
            ucwords(str_replace('_', ' ', $s->transport_mode      ?? '')),
            ucwords(str_replace('_', ' ', $s->accommodation_type  ?? '')),
            ucwords(str_replace('_', ' ', $s->coaching_center     ?? '')),
            $s->canteen_enrolled ? 'Yes' : 'No',
            $s->height ? $s->height.' cm' : '—',
            $s->weight ? $s->weight.' kg' : '—',
            $s->status == 1 ? 'Active' : 'Inactive',
            $s->remarks                          ?? '',
        ]);
    }

    protected function exportColumns(): array
    {
        return [
            'Admission No', 'Full Name', 'Class', 'Section', 'Roll No', 'Session', 'Category',
            'Gender', 'Date of Birth', 'Blood Group', 'Religion',
            'Mobile', 'Email', 'Username',
            'Perm. Province', 'Perm. District', 'Perm. Municipality', 'Perm. Address', 'Temp. Address',
            'Transport', 'Accommodation', 'Coaching', 'Canteen',
            'Height', 'Weight', 'Status', 'Remarks',
        ];
    }

    protected function exportFilename(): string
    {
        return 'students';
    }

    /**
     * Shared AJAX endpoint — returns students filtered by class/section (K-12) OR program/batch (Higher Ed).
     * GET /admin/ajax/students?class_id=&section_id=  (K-12)
     * GET /admin/ajax/students?program_id=&batch_id=  (Higher Ed)
     */
    public function ajaxStudents(Request $request)
    {
        // Audit S4 FIX: teachers can only query their assigned classes
        $requestingUser = auth()->user();
        $teacherClassIds = null;
        if ((int) $requestingUser?->user_type === 2) {
            $teacherClassIds = $requestingUser->teacherScope()->assignedClassIds();
        }

        if ($request->filled('program_id')) {
            $programId = (int) $request->program_id;
            $batchId   = $request->filled('batch_id') ? (int) $request->batch_id : null;

            $students = User::where('user_type', 3)
                ->where('status', 1)
                ->where('is_delete', 0)
                ->whereHas('programEnrollments', function ($q) use ($programId, $batchId) {
                    $q->where('program_id', $programId)
                      ->where('status', 'active');
                    if ($batchId) {
                        $q->where('batch_id', $batchId);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'last_name', 'admission_number', 'roll_number']);
        } else {
            $classId   = $request->filled('class_id') ? (int) $request->class_id : null;
            $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;

            if (! $classId) {
                return response()->json([]);
            }

            // Block teacher from querying classes outside their scope
            if ($teacherClassIds !== null && ! in_array($classId, $teacherClassIds)) {
                return response()->json([]);
            }

            $students = User::getStudentClass($classId, $sectionId)
                ->where('status', 1)
                ->values();
        }

        return response()->json($students->map(fn ($s) => [
            'id'               => $s->id,
            'name'             => trim($s->name . ' ' . ($s->last_name ?? '')),
            'admission_number' => $s->admission_number,
            'roll_number'      => $s->roll_number,
        ]));
    }

    // ── Private helpers ──────────────────────────────────────────────
    private function findOrFail($id): User
    {
        $student = User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->firstOrFail();

        // Employee scope check — deny access to students outside assigned sections
        $user = auth()->user();
        if ($user->user_type === 2 && ! $user->teacherScope()->canAccessStudent($student->id)) {
            abort(403, 'You do not have access to this student.');
        }

        return $student;
    }

    private function studentTasks(User $student, string $type)
    {
        if (! Schema::hasTable('homeworks')) {
            return collect();
        }

        return HomeworkModel::with(['subject'])
            ->where('class_id', $student->class_id)
            ->where(function ($query) use ($student) {
                $query->whereNull('section_id')
                    ->orWhere('section_id', $student->section_id);
            })
            ->where('is_delete', 0)
            ->when(
                $type === 'homework',
                fn ($query) => $query->where(function ($inner) {
                    $inner->where('task_type', 'homework')
                        ->orWhereNull('task_type');
                }),
                fn ($query) => $query->where('task_type', $type)
            )
            ->orderByDesc('homework_date')
            ->limit(8)
            ->get();
    }

    private function uploadPic(Request $request, ?string $oldPath, string $tenantId): ?string
    {
        if (! $request->hasFile('profile_pic')) {
            return null;
        }

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $file = $request->file('profile_pic');
        $name = Str::slug($request->name.' '.$request->last_name).'-'.time().'.'.$file->getClientOriginalExtension();

        return $file->storeAs("tenant/{$tenantId}/profile", $name, 'public');
    }
}
