<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;

class ForgotPasswordController extends Controller
{
    // ── Show Forgot Password Form ─────────────────────────────────────────────

    public function showForgotForm()
    {
        if (Auth::check()) {
            return redirect('/admin/dashboard');
        }

        return view('tenant.sms.auth.forget-password');
    }

    // ── Send Reset Link ───────────────────────────────────────────────────────

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Use Laravel's built-in password broker.
        // It scopes to the 'users' table which is already tenant-scoped via HasTenantScope.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', __($status));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    // ── Show Reset Password Form ──────────────────────────────────────────────

    public function showResetForm(Request $request, string $token)
    {
        return view('tenant.sms.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    // ── Process Reset ─────────────────────────────────────────────────────────

    public function resetPassword(Request $request)
    {
        // Honour the school's password policy (floor 8 for safety).
        $minLength = max(8, min(64, (int) \App\Models\SiteSetting::get('password_min_length', 8)));

        $request->validate([
            'token'                 => ['required'],
            'email'                 => ['required', 'email'],
            'password'              => ['required', \Illuminate\Validation\Rules\Password::min($minLength), 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'must_change_password' => false])
                     ->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('tenant.login')
                ->with('success', 'Password reset successfully. Please sign in.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
