<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use App\Models\UserLoginLog;
use App\Services\ImpersonationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $login = trim($request->input('email'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Resolve user — accept email address, username, OR Student ID
        // (admission_number). admission_number is unique per tenant, so within
        // this initialized-tenant context it resolves to exactly one student.
        // Username is preferred first to keep resolution deterministic when a
        // value could theoretically exist in both namespaces.
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $resolved = User::where('email', $login)->first();
        } else {
            $resolved = User::where('username', $login)->first()
                ?? User::where('admission_number', $login)->first();
        }

        $authed = false;
        if ($resolved && Hash::check($password, $resolved->password)) {
            if ($resolved->email) {
                $authed = Auth::attempt(['email' => $resolved->email, 'password' => $password], $remember);
            } else {
                // No email — log in directly
                Auth::login($resolved, $remember);
                $authed = true;
            }
        }

        if ($authed) {
            $request->session()->regenerate();

            // Block deactivated or soft-deleted users immediately
            $authedUser = Auth::user();
            if ((int) $authedUser->status !== 1 || (int) $authedUser->is_delete === 1) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()
                    ->withErrors(['email' => 'Your account has been deactivated. Please contact your administrator.'])
                    ->onlyInput('email');
            }

            // Parent accounts are retired (Parent → Student merge). Families now
            // sign in with the child's Student ID and use the student portal.
            if ((int) $authedUser->user_type === 4) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => "Parent logins have moved — please sign in with your child's Student ID."])
                    ->onlyInput('email');
            }

            // Block super admin accounts from logging into school portals
            $authedEmail = Auth::user()->email;
            if ($authedEmail && Admin::where('email', $authedEmail)->exists()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'These credentials belong to the super admin portal. Please login at the main portal.'])
                    ->onlyInput('email');
            }

            // Two-factor challenge (P2.3): credentials are correct, but don't
            // complete login yet — park the user id in the session, log out, and
            // send them to the second-factor step.
            if (Auth::user()->hasTwoFactorEnabled()) {
                $pendingId = Auth::id();
                Auth::logout();
                $request->session()->put('2fa.user_id', $pendingId);
                $request->session()->put('2fa.remember', $remember);

                return redirect()->route('tenant.2fa.challenge');
            }

            try {
                UserLoginLog::record(Auth::user(), $request);
            } catch (\Throwable $e) {
                report($e);
            }

            return redirect($this->dashboardPathFor((int) Auth::user()->user_type));
        }

        return back()
            ->withErrors(['email' => 'These credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function logout(Request $request, ImpersonationService $impersonation)
    {
        if (session()->has('impersonating')) {
            $data = $impersonation->end($request);
            $base = rtrim(config('app.url', 'http://yoursaas.test'), '/');

            if ($data && ! empty($data['tenant_id'])) {
                return redirect($base.'/superadmin/schools/'.$data['tenant_id'])
                    ->with('success', "Exited impersonation for \"{$data['tenant_name']}\".");
            }

            return redirect($base.'/superadmin/dashboard');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }

    private function dashboardPathFor(int $userType): string
    {
        return match ($userType) {
            1 => '/admin/dashboard',
            2 => '/sms/employee/dashboard',
            3 => '/sms/student/dashboard',
            4 => '/sms/parent/dashboard',
            default => '/admin/dashboard',
        };
    }
}
