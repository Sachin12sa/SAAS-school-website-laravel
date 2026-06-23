<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Enforces School Settings → Security → require_2fa_admin.
 *
 * When a school turns the toggle on, every School Admin (user_type 1) who has
 * not yet enrolled in TOTP is parked on the 2FA setup page until they do — they
 * can still reach the setup routes and log out, nothing else. The opt-in 2FA
 * enrolment for other roles is untouched; this only *forces* it for admins.
 *
 * No-op when: not authenticated, not a tenant User, not an admin, already
 * enrolled, or the setting is off / tenant context is unavailable. That keeps
 * the public website, the super-admin portal, and the mid-login 2FA challenge
 * (where no user is logged in yet) completely unaffected.
 */
class EnsureTwoFactorWhenRequired
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        // Only tenant School Admins are governed by this setting.
        if (! $user instanceof User || (int) $user->user_type !== 1) {
            return $next($request);
        }

        // Already enrolled — nothing to enforce.
        if ($user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        // Is the school requiring it? Tenant/setting may be unavailable on some
        // requests — fail open to the safe default (not required).
        try {
            $required = SiteSetting::get('require_2fa_admin', 'false') === 'true';
        } catch (\Throwable) {
            $required = false;
        }

        if (! $required) {
            return $next($request);
        }

        // Allow exactly the routes needed to enrol or leave — block everything else.
        if ($request->routeIs('security.two-factor', 'security.two-factor.*', 'logout', 'tenant.logout')) {
            return $next($request);
        }

        // Don't answer an AJAX/JSON caller with an HTML redirect.
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Your school requires two-factor authentication. Please set it up to continue.',
            ], 403);
        }

        return redirect()->route('security.two-factor')
            ->with('error', 'Your school requires two-factor authentication. Please set it up before continuing.');
    }
}
