<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = Admin::latest()->get();
        return view('central.superadmin.admins.index', compact('admins'));
    }

    public function store(Request $request)
    {
        Admin::create($request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', 'in:super_admin,support'],
        ]) + ['password' => Hash::make($request->password)]);

        return back()->with('success', 'Admin user created.');
    }

    public function destroy(Admin $admin)
    {
        if ($admin->id === auth('admin')->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        $admin->delete();
        return back()->with('success', 'Admin removed.');
    }
}