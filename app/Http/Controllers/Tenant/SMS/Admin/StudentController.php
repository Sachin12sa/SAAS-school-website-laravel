<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;
use App\Helpers\AdmissionNumber;
use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\StudentCategory;
use App\Models\User;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            $scope      = $user->teacherScope();
            $sectionIds = $scope->assignedSectionIds();
            $classIds   = $scope->assignedClassIds();

            $getRecord = User::getStudent(
                sectionIds: $sectionIds,
                classIds:   $classIds,
            );

            // Only show classes the employee is assigned to in the filter dropdown
            $getClass = ClassModel::whereIn('id', $classIds)->orderBy('name')->get();
        } else {
            // Admin — full access
            $getRecord = User::getStudent();
            $getClass  = ClassModel::getClass();
        }

        return view('tenant.sms.admin.students.index', [
            'getRecord'         => $getRecord,
            'getClass'          => $getClass,
            'getCurrentSession' => AcademicSessionModel::getCurrent(),
            'getSessions'       => AcademicSessionModel::getAll(),
        ]);
    }

    // ── Create form ─────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.students.create', [
            'suggestedId'        => AdmissionNumber::generateAdmissionNumber(tenant('id')),
            'getClass'           => ClassModel::getClass(),
            'getSessions'        => AcademicSessionModel::getAll(),
            'getCurrentSession'  => AcademicSessionModel::getCurrent(),
            'getParent'          => User::getParentListToStudent(),
            'getCategories'      => StudentCategory::orderBy('name')->get(),
            'suggestedUsername'  => User::generateUsername(tenant('subdomain'), 's'),
            'recentUsernames'    => User::where('user_type', 3)
                ->where('is_delete', 0)
                ->whereNotNull('username')
                ->orderByDesc('id')
                ->limit(6)
                ->pluck('username'),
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
        $tenantId = tenant('id');

        $request->validate([
            'name'             => 'required|string|max:100',
            'middle_name'      => 'nullable|string|max:100',
            'last_name'        => 'required|string|max:100',
            'admission_number' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'admission_number')->where('tenant_id', $tenantId),
            ],
            'roll_number'    => 'nullable|string|max:50',
            'class_id'       => 'required|integer|exists:classes,id',
            'section_id'     => 'nullable|integer|exists:class_sections,id',
            'session_id'     => 'nullable|integer|exists:academic_sessions,id',
            'gender'         => 'required|in:Male,Female,Other',
            'date_of_birth'  => 'required|date',
            'admission_date' => 'required|date',
            'email'          => [
                'nullable', 'email',
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', AcademicSessionModel::getCurrent()?->id)
                    ->whereNotNull('email'),
            ],
            'username'      => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId),
            ],
            'password'      => 'required|min:5',
            'status'        => 'required|in:0,1',
            'profile_pic'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group'   => 'nullable|string|max:10',
            'religion'      => 'nullable|string|max:50',
            'height'        => 'nullable|string|max:10',
            'weight'        => 'nullable|string|max:10',
            'category_id'      => 'nullable|integer',
            'perm_province'    => 'nullable|string|max:100',
            'perm_district'    => 'nullable|string|max:100',
            'perm_municipality'=> 'nullable|string|max:150',
            'perm_address'     => 'nullable|string|max:255',
            'temp_province'    => 'nullable|string|max:100',
            'temp_district'    => 'nullable|string|max:100',
            'temp_municipality'=> 'nullable|string|max:150',
            'temp_address'     => 'nullable|string|max:255',
        ]);

        $student                   = new User;
        $student->tenant_id        = $tenantId;
        $student->user_type        = 3;
        $student->name             = trim($request->name);
        $student->middle_name      = trim($request->middle_name);
        $student->last_name        = trim($request->last_name);
        $student->admission_number = trim($request->admission_number);
        $student->roll_number      = trim($request->roll_number);
        $student->class_id         = $request->class_id;
        $student->section_id       = $request->section_id ?: null;
        $student->session_id       = $request->session_id ?: AcademicSessionModel::getCurrent()?->id;
        $student->gender           = $request->gender;
        $student->date_of_birth    = $request->date_of_birth;
        $student->admission_date   = $request->admission_date;
        $student->blood_group      = trim($request->blood_group);
        $student->mobile_number    = trim($request->mobile_number);
        $student->religion         = trim($request->religion);
        $student->height           = trim($request->height);
        $student->weight           = trim($request->weight);
        $student->status           = $request->status;
        $student->email            = $request->filled('email') ? trim($request->email) : null;
        $student->username         = trim($request->username) ?: User::generateUsername(tenant('subdomain'), 's');
        $student->password         = Hash::make($request->password);
        $student->profile_pic      = $this->uploadPic($request, null, $tenantId);
        $student->category_id      = $request->category_id ?: null;
        $student->perm_province    = $request->perm_province;
        $student->perm_district    = $request->perm_district;
        $student->perm_municipality= $request->perm_municipality;
        $student->perm_address     = $request->perm_address;
        $student->temp_province    = $request->temp_province;
        $student->temp_district    = $request->temp_district;
        $student->temp_municipality= $request->temp_municipality;
        $student->temp_address     = $request->temp_address;
        $student->save();

        if (!empty($request->user_id)) {
            $student->parents()->sync($request->user_id);
        }

        return redirect()->route('admin.students.index')
            ->with('success', 'Student successfully added.');
    }

    // ── Edit form ────────────────────────────────────────────────────
    public function edit($id)
    {
        $student = $this->findOrFail($id);

        return view('tenant.sms.admin.students.edit', [
            'getRecord'       => $student,
            'getClass'        => ClassModel::getClass(),
            'getSessions'     => AcademicSessionModel::getAll(),
            'getParent'       => User::getParentListToStudent(),
            'selectedParents' => $student->parents->pluck('id')->toArray(),
            'getCategories'   => StudentCategory::orderBy('name')->get(),
            'suggestedUsername'  => $student->username ?: User::generateUsername(tenant('subdomain'), 's'),
            'recentUsernames'    => User::where('user_type', 3)
                ->where('is_delete', 0)
                ->whereNotNull('username')
                ->where('id', '!=', $student->id)
                ->orderByDesc('id')
                ->limit(6)
                ->pluck('username'),
            'getSections'     => $student->class_id
                ? ClassSectionModel::getSectionsByClass($student->class_id)
                : collect(),
        ]);
    }

    // ── Update ───────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $student  = $this->findOrFail($id);

        $request->validate([
            'name'             => 'required|string|max:100',
            'middle_name'      => 'nullable|string|max:100',
            'last_name'        => 'required|string|max:100',
            'admission_number' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'admission_number')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            'roll_number'    => 'nullable|string|max:50',
            'class_id'       => 'required|integer|exists:classes,id',
            'section_id'     => 'nullable|integer|exists:class_sections,id',
            'session_id'     => 'nullable|integer|exists:academic_sessions,id',
            'gender'         => 'required|in:Male,Female,Other',
            'date_of_birth'  => 'required|date',
            'admission_date' => 'required|date',
            'email'          => [
                'nullable', 'email',
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', $student->session_id)
                    ->ignore($id)
                    ->whereNotNull('email'),
            ],
            'username'      => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')
                    ->where('tenant_id', $tenantId)
                    ->ignore($id),
            ],
            'password'      => 'nullable|min:5',
            'status'        => 'required|in:0,1',
            'profile_pic'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group'   => 'nullable|string|max:10',
            'religion'      => 'nullable|string|max:50',
            'height'        => 'nullable|string|max:10',
            'weight'        => 'nullable|string|max:10',
            'category_id'      => 'nullable|integer',
            'perm_province'    => 'nullable|string|max:100',
            'perm_district'    => 'nullable|string|max:100',
            'perm_municipality'=> 'nullable|string|max:150',
            'perm_address'     => 'nullable|string|max:255',
            'temp_province'    => 'nullable|string|max:100',
            'temp_district'    => 'nullable|string|max:100',
            'temp_municipality'=> 'nullable|string|max:150',
            'temp_address'     => 'nullable|string|max:255',
        ]);

        $student->name             = trim($request->name);
        $student->middle_name      = trim($request->middle_name);
        $student->last_name        = trim($request->last_name);
        $student->admission_number = trim($request->admission_number);
        $student->roll_number      = trim($request->roll_number);
        $student->class_id         = $request->class_id;
        $student->section_id       = $request->section_id ?: null;
        $student->session_id       = $request->session_id ?: $student->session_id;
        $student->gender           = $request->gender;
        $student->date_of_birth    = $request->date_of_birth;
        $student->admission_date   = $request->admission_date;
        $student->blood_group      = trim($request->blood_group);
        $student->mobile_number    = trim($request->mobile_number);
        $student->religion         = trim($request->religion);
        $student->height           = trim($request->height);
        $student->weight           = trim($request->weight);
        $student->status           = $request->status;
        $student->email            = $request->filled('email') ? trim($request->email) : null;
        $student->username         = trim($request->username) ?: $student->username;
        $student->category_id      = $request->category_id ?: null;
        $student->perm_province    = $request->perm_province;
        $student->perm_district    = $request->perm_district;
        $student->perm_municipality= $request->perm_municipality;
        $student->perm_address     = $request->perm_address;
        $student->temp_province    = $request->temp_province;
        $student->temp_district    = $request->temp_district;
        $student->temp_municipality= $request->temp_municipality;
        $student->temp_address     = $request->temp_address;

        if ($request->filled('password')) {
            $student->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $student->profile_pic, $tenantId);
        if ($newPic) $student->profile_pic = $newPic;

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
            ->where(fn($q) => $q
                ->where('name',          'like', '%'.$request->search.'%')
                ->orWhere('last_name',   'like', '%'.$request->search.'%')
                ->orWhere('mobile_number','like','%'.$request->search.'%')
            )
            ->limit(20)
            ->get()
            ->map(fn($u) => [
                'id'    => $u->id,
                'text'  => $u->name.' '.$u->last_name,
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
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->where('users.user_type', 3)
            ->where('users.is_delete', 0)
            ->when($excludeId, fn($query) => $query->where('users.id', '!=', $excludeId))
            ->where(fn($query) => $query
                ->where('users.name',             'like', "%{$q}%")
                ->orWhere('users.last_name',       'like', "%{$q}%")
                ->orWhere('users.admission_number','like', "%{$q}%")
                ->orWhere('users.username',        'like', "%{$q}%")
            )
            ->limit(15)
            ->get()
            ->map(fn($s) => [
                'id'      => $s->id,
                'name'    => trim($s->name.' '.$s->last_name),
                'class'   => $s->class_name ?? '—',
                'section' => $s->section_name ?? '',
                'adm'     => $s->admission_number,
            ]);

        return response()->json(['results' => $results]);
    }

    // ── Exportable trait implementation ──────────────────────────────
    protected function getExportData()
    {
        return User::getStudents()->map(fn($s) => [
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

    protected function exportFilename(): string { return 'students'; }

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

    private function uploadPic(Request $request, ?string $oldPath, string $tenantId): ?string
    {
        if (! $request->hasFile('profile_pic')) return null;

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $file = $request->file('profile_pic');
        $name = Str::slug($request->name.' '.$request->last_name).'-'.time().'.'.$file->getClientOriginalExtension();

        return $file->storeAs("tenant/{$tenantId}/profile", $name, 'public');
    }
}
