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
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Check super admin first
        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            Auth::guard('admin')->user()->update(['last_login_at' => now()]);
            return redirect()->intended(route('superadmin.dashboard'));
        }

        // Check school admin (searches ALL tenants since tenancy not initialized here)
        $user = User::withoutGlobalScope('tenant')
                    ->where('email', $credentials['email'])
                    ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            $tenant = Tenant::find($user->tenant_id);

            if (! $tenant) {
                return back()->withErrors(['email' => 'Your account is not linked to a school.'])->onlyInput('email');
            }

            if ($tenant->status === 'suspended') {
                return back()->withErrors(['email' => 'This school account has been suspended.'])->onlyInput('email');
            }

            Auth::guard('web')->login($user, $request->boolean('remember'));
            $request->session()->regenerate();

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
    $appUrl = config('app.url');                           // http://yoursaas.test
    $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?? 'http';
    $host   = parse_url($appUrl, PHP_URL_HOST);            // yoursaas.test
    $port   = parse_url($appUrl, PHP_URL_PORT);            // null when using Herd

    $url = $scheme . '://' . $tenant->subdomain . '.' . $host;

    // Only add port if explicitly set (not needed with Herd)
    if ($port && $port !== 80 && $port !== 443) {
        $url .= ':' . $port;
    }

        $path = match ($userType) {
            2 => '/sms/teacher/dashboard',
            3 => '/sms/student/dashboard',
            4 => '/sms/parent/dashboard',
            5 => '/sms/accountant/dashboard',
            6 => '/sms/librarian/dashboard',
            default => '/admin/dashboard',
        };

        return $url . $path;
    }
}