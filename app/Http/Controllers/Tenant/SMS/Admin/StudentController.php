<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;
use App\Helpers\AdmissionNumber;
use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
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
        return view('tenant.sms.admin.students.index', [
            'getRecord'          => User::getStudent(),
            'getClass'           => ClassModel::getClass(),
            'getCurrentSession'  => AcademicSessionModel::getCurrent(),
            'getSessions'        => AcademicSessionModel::getAll(),
        ]);
    }

    // ── Create form ─────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.students.create', [
            'suggestedId'  => AdmissionNumber::generateAdmissionNumber(tenant('id')),
            'getClass'     => ClassModel::getClass(),
            'getSessions'  => AcademicSessionModel::getAll(),
            'getParent'    => User::getParentListToStudent(),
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
                'required', 'email',
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', AcademicSessionModel::getCurrent()?->id),
            ],
            'password'      => 'required|min:5',
            'status'        => 'required|in:0,1',
            'profile_pic'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'mobile_number' => 'nullable|string|min:8|max:15',
            'blood_group'   => 'nullable|string|max:10',
            'religion'      => 'nullable|string|max:50',
            'height'        => 'nullable|string|max:10',
            'weight'        => 'nullable|string|max:10',
        ]);

        $student                   = new User;
        $student->tenant_id        = $tenantId;
        $student->user_type        = 3;
        $student->role             = 'student';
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
        $student->email            = trim($request->email);
        $student->password         = Hash::make($request->password);
        $student->profile_pic      = $this->uploadPic($request, null, $tenantId);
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
                'required', 'email',
                Rule::unique('users', 'email')
                    ->where('tenant_id', $tenantId)
                    ->where('session_id', $student->session_id)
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
        $student->email            = trim($request->email);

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
        return User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->firstOrFail();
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