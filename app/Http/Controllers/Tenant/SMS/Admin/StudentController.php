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

        return view('tenant.sms.admin.students.show', [
            'student' => $student,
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
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', AcademicSessionModel::getCurrent()?->id)
                    ->whereNotNull('email'),
            ],
            'username' => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId),
            ],
            'password' => 'required|min:5',
            'status' => 'required|in:0,1',
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group' => 'nullable|string|max:10',
            'religion' => 'nullable|string|max:50',
            'height' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'category_id' => 'nullable|integer',
            'perm_province' => 'nullable|string|max:100',
            'perm_district' => 'nullable|string|max:100',
            'perm_municipality' => 'nullable|string|max:150',
            'perm_address' => 'nullable|string|max:255',
            'temp_province' => 'nullable|string|max:100',
            'temp_district' => 'nullable|string|max:100',
            'temp_municipality' => 'nullable|string|max:150',
            'temp_address' => 'nullable|string|max:255',
        ]);

        $student = new User;
        $student->tenant_id = $tenantId;
        $student->user_type = 3;
        $student->name = trim($request->name);
        $student->middle_name = trim($request->middle_name);
        $student->last_name = trim($request->last_name);
        $student->admission_number = trim($request->admission_number);
        $student->roll_number = trim($request->roll_number);
        $student->class_id = $request->class_id;
        $student->section_id = $request->section_id ?: null;
        $student->session_id = $request->session_id ?: AcademicSessionModel::getCurrent()?->id;
        $student->gender = $request->gender;
        $student->date_of_birth = $request->date_of_birth;
        $student->admission_date = $request->admission_date;
        $student->blood_group = trim($request->blood_group);
        $student->mobile_number = trim($request->mobile_number);
        $student->religion = trim($request->religion);
        $student->height = trim($request->height);
        $student->weight = trim($request->weight);
        $student->status = $request->status;
        $student->email = $request->filled('email') ? trim($request->email) : null;
        $student->username = trim($request->username) ?: User::generateUsername(tenant('subdomain'), 's');
        $student->password = Hash::make($request->password);
        $student->profile_pic = $this->uploadPic($request, null, $tenantId);
        $student->category_id = $request->category_id ?: null;
        $student->perm_province = $request->perm_province;
        $student->perm_district = $request->perm_district;
        $student->perm_municipality = $request->perm_municipality;
        $student->perm_address = $request->perm_address;
        $student->temp_province = $request->temp_province;
        $student->temp_district = $request->temp_district;
        $student->temp_municipality = $request->temp_municipality;
        $student->temp_address = $request->temp_address;
        $student->save();

        if (! empty($request->user_id)) {
            $student->parents()->sync($request->user_id);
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

        return redirect()->route('admin.students.index')
            ->with('success', 'Student successfully added.');
    }

    // ── Edit form ────────────────────────────────────────────────────
    public function edit($id)
    {
        $student = $this->findOrFail($id);

        return view('tenant.sms.admin.students.edit', [
            'getRecord' => $student,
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

        $request->validate([
            'name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'admission_number' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'admission_number')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            'roll_number' => 'nullable|string|max:50',
            'class_id' => 'required|integer|exists:classes,id',
            'section_id' => 'nullable|integer|exists:class_sections,id',
            'session_id' => 'nullable|integer|exists:academic_sessions,id',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date',
            'admission_date' => 'required|date',
            'email' => [
                'nullable', 'email',
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', $student->session_id)
                    ->ignore($id)
                    ->whereNotNull('email'),
            ],
            'username' => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            'password' => 'nullable|min:5',
            'status' => 'required|in:0,1',
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group' => 'nullable|string|max:10',
            'religion' => 'nullable|string|max:50',
            'height' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'category_id' => 'nullable|integer',
            'perm_province' => 'nullable|string|max:100',
            'perm_district' => 'nullable|string|max:100',
            'perm_municipality' => 'nullable|string|max:150',
            'perm_address' => 'nullable|string|max:255',
            'temp_province' => 'nullable|string|max:100',
            'temp_district' => 'nullable|string|max:100',
            'temp_municipality' => 'nullable|string|max:150',
            'temp_address' => 'nullable|string|max:255',
        ]);

        $student->name = trim($request->name);
        $student->middle_name = trim($request->middle_name);
        $student->last_name = trim($request->last_name);
        $student->admission_number = trim($request->admission_number);
        $student->roll_number = trim($request->roll_number);
        $student->class_id = $request->class_id;
        $student->section_id = $request->section_id ?: null;
        $student->session_id = $request->session_id ?: $student->session_id;
        $student->gender = $request->gender;
        $student->date_of_birth = $request->date_of_birth;
        $student->admission_date = $request->admission_date;
        $student->blood_group = trim($request->blood_group);
        $student->mobile_number = trim($request->mobile_number);
        $student->religion = trim($request->religion);
        $student->height = trim($request->height);
        $student->weight = trim($request->weight);
        $student->status = $request->status;
        $student->email = $request->filled('email') ? trim($request->email) : null;
        $student->username = trim($request->username) ?: $student->username;
        $student->category_id = $request->category_id ?: null;
        $student->perm_province = $request->perm_province;
        $student->perm_district = $request->perm_district;
        $student->perm_municipality = $request->perm_municipality;
        $student->perm_address = $request->perm_address;
        $student->temp_province = $request->temp_province;
        $student->temp_district = $request->temp_district;
        $student->temp_municipality = $request->temp_municipality;
        $student->temp_address = $request->temp_address;

        if ($request->filled('password')) {
            $student->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $student->profile_pic, $tenantId);
        if ($newPic) {
            $student->profile_pic = $newPic;
        }

        $student->save();
        $student->parents()->sync($request->user_id ?? []);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student successfully updated.');
    }

    // ── Destroy (soft delete) ────────────────────────────────────────
    public function destroy($id)
    {
        $this->findOrFail($id)->update(['is_delete' => 1]);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student deleted.');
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
        $getClass = ClassModel::getClass();
        // Build id→name maps for classes so the view doesn't need relationships
        $classMap = ClassModel::pluck('name', 'id');

        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->when($request->class_id, fn ($q) => $q->where('class_id', $request->class_id))
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'class_id', 'section_id', 'admission_number', 'transport_mode', 'accommodation_type']);

        return view('tenant.sms.admin.students.services', [
            'students' => $students,
            'getClass' => $getClass,
            'classMap' => $classMap,
        ]);
    }

    public function saveServices(Request $request)
    {
        $request->validate([
            'services' => 'required|array',
            'services.*.id' => 'required|integer|exists:users,id',
            'services.*.transport_mode' => 'nullable|in:bus,walking,dropped_by_parent,personal_vehicle,other',
            'services.*.accommodation_type' => 'nullable|in:hostel,day_scholar,boarding,other',
        ]);

        $tenantId = tenant('id');
        $updated = 0;

        foreach ($request->services as $row) {
            $affected = User::where('id', $row['id'])
                ->where('tenant_id', $tenantId)
                ->where('user_type', 3)
                ->update([
                    'transport_mode' => $row['transport_mode'] ?? null,
                    'accommodation_type' => $row['accommodation_type'] ?? null,
                ]);
            $updated += $affected;
        }

        return response()->json(['success' => true, 'message' => "{$updated} student record(s) updated."]);
    }

    // ── Exportable trait implementation ──────────────────────────────
    protected function getExportData()
    {
        return User::getStudents()->map(fn ($s) => [
            $s->admission_number,
            $s->name.' '.$s->last_name,
            $s->class_name ?? '—',
            $s->section_name ?? '—',
            $s->gender ?? '—',
            $s->mobile_number ?? '—',
            $s->email,
            $s->status == 1 ? 'Active' : 'Inactive',
        ]);
    }

    protected function exportColumns(): array
    {
        return ['Admission No', 'Name', 'Class', 'Section', 'Gender', 'Mobile', 'Email', 'Status'];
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
