<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    use Exportable;

    // ── List ────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.teachers.index', [
             'header_title' => 'Teachers',
            'getRecord' => User::getTeacher(),
        ]);
    }

    // ── Create form ──────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.teachers.create', [
             'header_title' => 'Teachers',
        ]);
    }

    // ── Store ────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $request->validate([
            'name'              => 'required|string|max:100',
            'middle_name'       => 'nullable|string|max:100',
            'last_name'         => 'required|string|max:100',
            'gender'            => 'required|in:Male,Female,Other',
            'date_of_birth'     => 'required|date',
            'date_of_joining'   => 'required|date',
            'mobile_number'     => 'required|string|max:15|min:6',
            'marital_status'    => 'nullable|in:0,1',
            'current_address'   => 'nullable|string|max:255',
            'permanent_address' => 'nullable|string|max:255',
            'qualification'     => 'nullable|string|max:255',
            'work_experience'   => 'nullable|string|max:255',
            'status'            => 'required|in:0,1',
            'password'          => ['required', \Illuminate\Validation\Rules\Password::defaults()],
            'profile_pic'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => [
                'required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId),
            ],
        ]);

        $teacher                    = new User;
        $teacher->tenant_id         = $tenantId;
        $teacher->user_type         = 2;
        $teacher->role              = 'teacher';
        $teacher->name              = trim($request->name);
        $teacher->middle_name       = trim($request->middle_name);
        $teacher->last_name         = trim($request->last_name);
        $teacher->gender            = $request->gender;
        $teacher->date_of_birth     = $request->date_of_birth;
        $teacher->date_of_joining   = $request->date_of_joining;
        $teacher->mobile_number     = trim($request->mobile_number);
        $teacher->marital_status    = $request->marital_status;
        $teacher->current_address   = trim($request->current_address);
        $teacher->permanent_address = trim($request->permanent_address);
        $teacher->qualification     = trim($request->qualification);
        $teacher->work_experience   = trim($request->work_experience);
        $teacher->status            = $request->status;
        $teacher->email             = trim($request->email);
        $teacher->password          = Hash::make($request->password);
        $teacher->profile_pic       = $this->uploadPic($request, null, $tenantId);
        $teacher->save();

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher successfully added.');
    }

    // ── Edit form ────────────────────────────────────────────────────
    public function edit($id)
    {
        return view('tenant.sms.admin.teachers.edit', [
            'header_title' => 'Edit Teacher',
            'getRecord' => $this->findOrFail($id),
        ]);
    }

    // ── Update ───────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $teacher  = $this->findOrFail($id);

        $request->validate([
            'name'              => 'required|string|max:100',
            'middle_name'       => 'nullable|string|max:100',
            'last_name'         => 'required|string|max:100',
            'gender'            => 'required|in:Male,Female,Other',
            'date_of_birth'     => 'required|date',
            'date_of_joining'   => 'required|date',
            'mobile_number'     => 'required|string|max:15|min:8',
            'marital_status'    => 'nullable|in:0,1',
            'current_address'   => 'nullable|string|max:255',
            'permanent_address' => 'nullable|string|max:255',
            'qualification'     => 'nullable|string|max:255',
            'work_experience'   => 'nullable|string|max:255',
            'status'            => 'required|in:0,1',
            'profile_pic'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => [
                'required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($id),
            ],
        ]);

        $teacher->name              = trim($request->name);
        $teacher->middle_name       = trim($request->middle_name);
        $teacher->last_name         = trim($request->last_name);
        $teacher->gender            = $request->gender;
        $teacher->date_of_birth     = $request->date_of_birth;
        $teacher->date_of_joining   = $request->date_of_joining;
        $teacher->mobile_number     = trim($request->mobile_number);
        $teacher->marital_status    = $request->marital_status;
        $teacher->current_address   = trim($request->current_address);
        $teacher->permanent_address = trim($request->permanent_address);
        $teacher->qualification     = trim($request->qualification);
        $teacher->work_experience   = trim($request->work_experience);
        $teacher->status            = $request->status;
        $teacher->email             = trim($request->email);

        if ($request->filled('password')) {
            $teacher->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $teacher->profile_pic, $tenantId);
        if ($newPic) $teacher->profile_pic = $newPic;

        $teacher->save();

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher successfully updated.');
    }

    // ── Destroy (soft delete) ────────────────────────────────────────
    public function destroy($id)
    {
        $user = $this->findOrFail($id);
        $user->is_delete = 1;
        $user->save();

        return redirect()->route('admin.teachers.index')->with('success', 'Teacher deleted.');
    }

    // ── Exportable trait ─────────────────────────────────────────────
    protected function getExportData()
    {
        return User::getTeacher()->getCollection()->map(fn($t) => [
            $t->name.' '.$t->last_name,
            $t->email,
            $t->mobile_number ?? '—',
            $t->gender ?? '—',
            $t->qualification ?? '—',
            $t->status == 1 ? 'Active' : 'Inactive',
        ]);
    }

    protected function exportColumns(): array
    {
        return ['Name', 'Email', 'Mobile', 'Gender', 'Qualification', 'Status'];
    }

    protected function exportFilename(): string { return 'teachers'; }

    // ── Private helpers ──────────────────────────────────────────────
    private function findOrFail($id): User
    {
        return User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 2)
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