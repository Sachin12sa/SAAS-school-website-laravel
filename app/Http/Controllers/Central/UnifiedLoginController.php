<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UnifiedLoginController extends Controller
{
    public function show()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('superadmin.dashboard');
        }
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            if ($user?->tenant_id) {
                $tenant = Tenant::find($user->tenant_id);
                if ($tenant) {
                    return redirect($this->tenantUserUrl($tenant, (int) $user->user_type));
                }
            }
        }

        // Points to resources/views/central/login.blade.php
        return view('central.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Check super admin first
        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            Auth::guard('admin')->user()->update(['last_login_at' => now()]);
            $request->session()->forget('url.intended');

            return redirect()->route('superadmin.dashboard');
        }

        // Check school user (searches ALL tenants since tenancy not initialized
        // here). An email may legitimately exist on more than one school
        // (e.g. a parent), so disambiguate by the password that actually
        // matches — this routes the person to the correct school instead of
        // whichever row happened to have the lowest id.
        $user = User::withoutGlobalScope('tenant')
            ->where('email', $credentials['email'])
            ->get()
            ->first(fn ($candidate) => Hash::check($credentials['password'], $candidate->password));

        if ($user) {
            $tenant = Tenant::find($user->tenant_id);

            if (! $tenant) {
                return back()->withErrors(['email' => 'Your account is not linked to a school.'])->onlyInput('email');
            }

            if ($tenant->status === 'suspended') {
                return back()->withErrors(['email' => 'This school account has been suspended.'])->onlyInput('email');
            }

            Auth::guard('web')->login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            // We are about to redirect to a DIFFERENT subdomain (the tenant).
            // Persist the session synchronously NOW so it exists before the
            // browser's first request to the subdomain. Otherwise, with the
            // file driver, the session is written only at end-of-request (after
            // the response is flushed), the tenant sees no session, and the user
            // has to refresh to "land" in the admin area.
            $request->session()->save();

            return redirect($this->tenantUserUrl($tenant, (int) $user->user_type));
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
    // public function logoutTenant(Request $request)
    // {
    //     Auth::guard('admin')->logout();
    //     Auth::guard('web')->logout();
    //     $request->session()->invalidate();
    //     $request->session()->regenerateToken();
    //     return redirect()->route('login');
    // }

    private function tenantUserUrl(Tenant $tenant, int $userType): string
    {
        $path = match ($userType) {
            2 => '/sms/teacher/dashboard',
            3 => '/sms/student/dashboard',
            4 => '/sms/parent/dashboard',
            default => '/admin/dashboard',
        };

        return $tenant->primaryUrl($path);
    }
}
