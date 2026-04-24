<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect($this->dashboardPathFor((int) Auth::user()->user_type));
        }

        return view('tenant.sms.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Block super admin accounts from logging into school portals
            if (Admin::where('email', $credentials['email'])->exists()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'These credentials belong to the super admin portal. Please login at the main portal.'])
                    ->onlyInput('email');
            }

            $user = Auth::user();

            return redirect($this->dashboardPathFor((int) $user->user_type));
        }

        return back()
            ->withErrors(['email' => 'These credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.sms.auth.login', ['subdomain' => tenant('subdomain')]);
    }

    private function dashboardPathFor(int $userType): string
    {
        return match ($userType) {
            1 => '/admin/dashboard',
            2 => '/sms/teacher/dashboard',
            3 => '/sms/student/dashboard',
            4 => '/sms/parent/dashboard',
            5 => '/sms/accountant/dashboard',
            6 => '/sms/librarian/dashboard',
            default => '/admin/dashboard',
        };
    }
}