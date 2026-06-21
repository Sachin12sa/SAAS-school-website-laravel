<?php
namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Traits\Exportable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    use Exportable;

    // ── List ──────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.admin.index', [
            'header_title' => 'Admin',
            'getRecord' => User::getAdmin(),
        ]);
    }

    // ── Create ────────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.admin.create',[
            'header_title' => 'Add Admin',
        ]);
    }

    // ── Store ─────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'email' => ['required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', tenant('id'))],
            'password' => ['required', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $user = new User;
        $user->tenant_id = tenant('id');
        $user->name = trim($request->name);
        $user->email = trim($request->email);
        $user->password = Hash::make($request->password);
        $user->role = 'admin';
        $user->user_type = 1;

        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $fileName = Str::slug($request->name) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $user->profile_pic = $file->storeAs("tenant/" . tenant('id') . "/profile", $fileName, 'public');
        }

        $user->save();

        return redirect()->route('admin.admins.index')->with('success', 'Admin added.');
    }

    public function edit($id)
    {
        
        return view('tenant.sms.admin.admin.edit', [
            'header_title' => 'Edit Admin',
            'getRecord' => $this->findOrFail($id),
        ]);
    }

    public function update(Request $request, $id)
    {

        $request->validate([
            'name'  => 'required|string|max:100',
            'email' => ['required', 'email',
                Rule::unique('users', 'email')->where('tenant_id', tenant('id'))->ignore($id)],
        ]);

        $user = $this->findOrFail($id);
        $user->name = trim($request->name);
        $user->email = trim($request->email);
        $user->role = 'admin';
        $user->user_type = 1;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $fileName = Str::slug($request->name) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $user->profile_pic = $file->storeAs("tenant/" . tenant('id') . "/profile", $fileName, 'public');
        }

        $user->save();

        return redirect()->route('admin.admins.index')->with('success', 'Admin updated.');
    }

    public function destroy($id)
    {
        $user = $this->findOrFail($id);
        $user->is_delete = 1;
        $user->save();

        return redirect()->route('admin.admins.index')->with('success', 'Admin deleted.');
    }

    // ── Export (free via Exportable trait) ────────────────────────
    protected function getExportData()   { return User::getAdmin()->getCollection(); }
    protected function exportColumns()   { return ['Name', 'Email', 'Mobile', 'Class']; }
    protected function exportFilename()  { return 'admin'; }

    // ── Private ───────────────────────────────────────────────────
    private function findOrFail($id): User
    {
        return User::where('id', $id)
            ->where('tenant_id', tenant('id'))
            ->where('user_type', 1) // admin
            ->where('is_delete', 0)
            ->firstOrFail();
    }
}