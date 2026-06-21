<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = Admin::latest()->get();
        return view('central.superadmin.admins.index', compact('admins'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'unique:admins,email'],
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
            'role'     => ['required', 'in:super_admin,support'],
        ]);

        // The Admin model casts 'password' => 'hashed', so this is hashed on save.
        Admin::create($data);

        return back()->with('success', 'Admin user created.');
    }

    public function edit(Admin $admin)
    {
        return view('central.superadmin.admins.edit', compact('admin'));
    }

    public function update(Request $request, Admin $admin)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'unique:admins,email,' . $admin->id],
            'password' => ['nullable', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
            'role'     => ['required', 'in:super_admin,support'],
        ]);

        // Prevent an admin from changing their own role — avoids accidentally
        // locking themselves out of admin management (which is super-admin only).
        if ($admin->id === auth('admin')->id() && $data['role'] !== $admin->role) {
            return back()->with('error', 'You cannot change your own role.')->withInput();
        }

        $admin->name  = $data['name'];
        $admin->email = $data['email'];
        $admin->role  = $data['role'];

        if (! empty($data['password'])) {
            // The Admin model casts 'password' => 'hashed', so this is hashed on save.
            $admin->password = $data['password'];
        }

        $admin->save();

        return redirect()->route('superadmin.admins.index')->with('success', "Admin \"{$admin->name}\" updated.");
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