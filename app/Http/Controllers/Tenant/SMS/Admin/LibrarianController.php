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

class LibrarianController extends Controller
{
    use Exportable;

    // ── List ─────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.librarians.index', [
            'getRecord' => User::getUser(6),   // user_type=6
        ]);
    }

    // ── Create form ───────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.librarians.create');
    }

    // ── Store ─────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $request->validate([
            'name'              => 'required|string|max:100',
            'middle_name'       => 'nullable|string|max:100',
            'last_name'         => 'required|string|max:100',
            'gender'            => 'required|in:Male,Female,Other',
            'mobile_number'     => 'required|string|min:6|max:15',
            'status'            => 'required|in:0,1',
            'password'          => 'required|min:6',
            'date_of_birth'     => 'nullable|date',
            'date_of_joining'   => 'nullable|date',
            'marital_status'    => 'nullable|in:0,1',
            'qualification'     => 'nullable|string|max:255',
            'work_experience'   => 'nullable|string|max:255',
            'current_address'   => 'nullable|string|max:500',
            'permanent_address' => 'nullable|string|max:500',
            'note'              => 'nullable|string|max:500',
            'profile_pic'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => [
                'required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId),
            ],
        ]);

        $user                    = new User;
        $user->tenant_id         = $tenantId;
        $user->user_type         = 6;  
        $user->role              = 'librarian';           
        $user->name              = trim($request->name);
        $user->middle_name       = trim($request->middle_name);
        $user->last_name         = trim($request->last_name);
        $user->email             = trim($request->email);
        $user->password          = Hash::make($request->password);
        $user->gender            = $request->gender;
        $user->mobile_number     = trim($request->mobile_number);
        $user->status            = $request->status;
        $user->date_of_birth     = $request->date_of_birth ?: null;
        $user->date_of_joining   = $request->date_of_joining ?: null;
        $user->marital_status    = $request->marital_status;
        $user->qualification     = trim($request->qualification);
        $user->work_experience   = trim($request->work_experience);
        $user->current_address   = trim($request->current_address);
        $user->permanent_address = trim($request->permanent_address);
        $user->profile_pic       = $this->uploadPic($request, null, $tenantId);
        $user->save();

        return redirect()->route('admin.librarians.index')
            ->with('success', 'Librarian successfully created.');
    }

    // ── Edit form ──────────────────────────────────────────────────
    public function edit($id)
    {
        return view('tenant.sms.admin.librarians.edit', [
            'getRecord' => $this->findOrFail($id),
        ]);
    }

    // ── Update ────────────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $tenantId = tenant('id');
        $user     = $this->findOrFail($id);

        $request->validate([
            'name'              => 'required|string|max:100',
            'middle_name'       => 'nullable|string|max:100',
            'last_name'         => 'required|string|max:100',
            'gender'            => 'required|in:Male,Female,Other',
            'mobile_number'     => 'required|string|min:6|max:15',
            'status'            => 'required|in:0,1',
            'date_of_birth'     => 'nullable|date',
            'date_of_joining'   => 'nullable|date',
            'marital_status'    => 'nullable|in:0,1',
            'qualification'     => 'nullable|string|max:255',
            'work_experience'   => 'nullable|string|max:255',
            'current_address'   => 'nullable|string|max:500',
            'permanent_address' => 'nullable|string|max:500',
            'note'              => 'nullable|string|max:500',
            'profile_pic'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => [
                'required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($id),
            ],
        ]);

        $user->name              = trim($request->name);
        $user->middle_name       = trim($request->middle_name);
        $user->last_name         = trim($request->last_name);
        $user->email             = trim($request->email);
        $user->gender            = $request->gender;
        $user->mobile_number     = trim($request->mobile_number);
        $user->status            = $request->status;
        $user->date_of_birth     = $request->date_of_birth ?: null;
        $user->date_of_joining   = $request->date_of_joining ?: null;
        $user->marital_status    = $request->marital_status;
        $user->qualification     = trim($request->qualification);
        $user->work_experience   = trim($request->work_experience);
        $user->current_address   = trim($request->current_address);
        $user->permanent_address = trim($request->permanent_address);

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $newPic = $this->uploadPic($request, $user->profile_pic, $tenantId);
        if ($newPic) $user->profile_pic = $newPic;

        $user->save();

        return redirect()->route('admin.librarians.index')
            ->with('success', 'Librarian successfully updated.');
    }

    // ── Destroy (soft delete) ──────────────────────────────────────
    public function destroy($id)
    {
        $this->findOrFail($id)->update(['is_delete' => 1]);

        return redirect()->route('admin.librarians.index')
            ->with('success', 'Librarian deleted.');
    }

    // ── Exportable ────────────────────────────────────────────────
    protected function getExportData()
    {
        return User::getUser(6)->map(fn($u) => [
            $u->name.' '.$u->last_name,
            $u->email,
            $u->mobile_number ?? '—',
            $u->gender ?? '—',
            $u->qualification ?? '—',
            $u->status == 1 ? 'Active' : 'Inactive',
        ]);
    }

    protected function exportColumns(): array
    {
        return ['Name', 'Email', 'Mobile', 'Gender', 'Qualification', 'Status'];
    }

    protected function exportFilename(): string { return 'librarians'; }

    // ── Private helpers ────────────────────────────────────────────
    private function findOrFail($id): User
    {
        return User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 6)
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