<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ParentController extends Controller
{
    use Exportable;

    // ── List ────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.parents.index', [
            'header_title' => 'Parents',
            'getRecord' => User::getParent(),
        ]);
    }

    // ── Create form ──────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.parents.create', [
            'header_title' => 'Add Parent',
            'suggestedUsername' => User::generateUsername(tenant('subdomain'), 'p'),
            'recentUsernames' => User::where('user_type', 4)
                ->where('is_delete', 0)
                ->whereNotNull('username')
                ->orderByDesc('id')
                ->limit(6)
                ->pluck('username'),
        ]);
    }

    // ── Store ────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $request->validate([
            'name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'mobile_number' => 'required|string|max:15|min:8',
            'blood_group' => 'nullable|string|max:10',
            'occupation' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'status' => 'required|in:0,1',
            'username' => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId),
            ],
            'password' => 'required|min:6',
            'profile_pic' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->whereNotNull('email'),
            ],
        ]);

        $parent = new User;
        $parent->tenant_id = $tenantId;
        $parent->user_type = 4;
        $parent->name = trim($request->name);
        $parent->middle_name = trim($request->middle_name);
        $parent->last_name = trim($request->last_name);
        $parent->gender = $request->gender;
        $parent->mobile_number = trim($request->mobile_number);
        $parent->blood_group = trim($request->blood_group);
        $parent->occupation = trim($request->occupation);
        $parent->current_address = trim($request->address);
        $parent->status = $request->status;
        $parent->email = $request->filled('email') ? trim($request->email) : null;
        $parent->username = trim($request->username) ?: User::generateUsername(tenant('subdomain'), 'p');
        $parent->password = Hash::make($request->password);
        $parent->profile_pic = $this->uploadPic($request, null, $tenantId);
        $parent->save();

        return redirect()->route('admin.parents.index')
            ->with('success', 'Parent successfully added.');
    }

    // ── Edit form ────────────────────────────────────────────────────
    public function edit($id)
    {
        return view('tenant.sms.admin.parents.edit', [
            'header_title' => 'Edit Parent',
            'getRecord' => $this->findOrFail($id),
        ]);
    }

    // ── Update ───────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $parent = $this->findOrFail($id);

        $request->validate([
            'name'         => 'required|string|max:100',
            'middle_name'  => 'nullable|string|max:100',
            'last_name'    => 'required|string|max:100',
            'gender'       => 'required|in:Male,Female,Other',
            'mobile_number'=> 'required|string|max:15|min:8',
            'blood_group'  => 'nullable|string|max:10',
            'occupation'   => 'nullable|string|max:100',
            'address'      => 'nullable|string|max:255',
            'status'       => 'required|in:0,1',
            'username'     => [
                'nullable', 'string', 'max:100',
                Rule::unique('users', 'username')->where('tenant_id', $tenantId)->ignore($id),
            ],
            'profile_pic'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email'        => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($id)->whereNotNull('email'),
            ],
        ]);

        $parent->name           = trim($request->name);
        $parent->middle_name    = trim($request->middle_name);
        $parent->last_name      = trim($request->last_name);
        $parent->gender         = $request->gender;
        $parent->mobile_number  = trim($request->mobile_number);
        $parent->blood_group    = trim($request->blood_group);
        $parent->occupation     = trim($request->occupation);
        $parent->current_address= trim($request->address);
        $parent->status         = $request->status;
        $parent->email          = $request->filled('email') ? trim($request->email) : null;
        // Update username only if provided (guard: cannot become empty, keep old if blank)
        if ($request->filled('username')) {
            $parent->username = trim($request->username);
        }

        if ($request->filled('password')) {
            $parent->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $parent->profile_pic, $tenantId);
        if ($newPic) {
            $parent->profile_pic = $newPic;
        }

        $parent->save();

        return redirect()->route('admin.parents.index')
            ->with('success', 'Parent successfully updated.');
    }

    // ── Destroy (soft delete) ────────────────────────────────────────
    public function destroy($id)
    {
        $this->findOrFail($id)->update(['is_delete' => 1]);

        return redirect()->route('admin.parents.index')
            ->with('success', 'Parent deleted.');
    }

    // ── Assign student to parent ─────────────────────────────────────
    public function myStudents($id)
    {
        return view('tenant.sms.admin.parents.my_student', [
            'header_title' => 'Parent Students',
            'parent_id' => $id,
            'getParent' => $this->findOrFail($id),
            'getRecord' => User::getMyStudent($id),
            'getSearchStudent' => User::getSearchStudent(),
        ]);
    }

    public function assignStudent($parent_id, $student_id)
    {
        $parent  = $this->findOrFail($parent_id);
        $student = User::where('id', $student_id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 3)
            ->firstOrFail();

        // Use the pivot relationship — attach only if not already linked
        if (! $parent->students()->where('student_id', $student->id)->exists()) {
            $parent->students()->attach($student->id);
        }

        return back()->with('success', 'Student assigned to parent.');
    }

    public function removeStudent($parent_id, $student_id)
    {
        $parent  = $this->findOrFail($parent_id);
        $student = User::where('id', $student_id)
            ->where('tenant_id', tenant('id'))
            ->firstOrFail();

        $parent->students()->detach($student->id);

        return back()->with('success', 'Student removed from parent.');
    }

    // ── Create parent via AJAX (from student add form) ───────────────
    public function storeAjax(Request $request)
    {
        $tenantId = tenant('id');
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'mobile_number' => 'required|string|min:8|max:15',
            'occupation' => 'nullable|string|max:100',
            'blood_group' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:255',
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->where('tenant_id', $tenantId)],
            'status' => 'required|in:0,1',
            'password' => 'required|min:5',
            'email' => [
                'nullable', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->whereNotNull('email'),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $parent = new User;
        $parent->tenant_id = $tenantId;
        $parent->user_type = 4;
        $parent->name = trim($request->name);
        $parent->middle_name = trim($request->middle_name ?? '');
        $parent->last_name = trim($request->last_name);
        $parent->email = $request->filled('email') ? trim($request->email) : null;
        $parent->username = trim($request->username) ?: User::generateUsername(tenant('subdomain'), 'p');
        $parent->password = Hash::make($request->filled('password') ? $request->password : 'parent123');
        $parent->gender = $request->gender;
        $parent->mobile_number = trim($request->mobile_number ?? '');
        $parent->occupation = trim($request->occupation ?? '');
        $parent->blood_group = trim($request->blood_group ?? '');
        $parent->current_address = trim($request->address ?? '');
        $parent->status = $request->status;
        $parent->save();

        return response()->json([
            'success' => true,
            'message' => 'Parent created.',
            'parent' => [
                'id' => $parent->id,
                'name' => $parent->name.' '.$parent->last_name,
                'email' => $parent->email ?? '',
                'mobile' => $parent->mobile_number,
                'username' => $parent->username,
            ],
        ]);
    }

    // ── Exportable ───────────────────────────────────────────────────
    protected function getExportData(array $ids = [])
    {
        return User::where('user_type', 4)
            ->where('is_delete', 0)
            ->when(! empty($ids), fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                trim($p->name.' '.$p->last_name),
                $p->email ?? '—',
                $p->mobile_number ?? '—',
                $p->gender ?? '—',
                $p->occupation ?? '—',
                $p->status == 1 ? 'Active' : 'Inactive',
            ]);
    }

    protected function exportColumns(): array
    {
        return ['Name', 'Email', 'Mobile', 'Gender', 'Occupation', 'Status'];
    }

    protected function exportFilename(): string
    {
        return 'parents';
    }

    // ── Private helpers ──────────────────────────────────────────────
    private function findOrFail($id): User
    {
        return User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 4)
            ->where('is_delete', 0)
            ->firstOrFail();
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
