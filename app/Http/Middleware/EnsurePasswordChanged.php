<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forced first-login password reset (P2.2).
 *
 * A logged-in tenant user with must_change_password = true is bounced to their
 * portal's change-password page until they set a new password. Runs in the web
 * group, so it no-ops for guests and for the central admin guard (where
 * $request->user() on the default web guard is null).
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->must_change_password) {
            // Allow the routes the user needs to actually change the password
            // (any portal: change / forgot / reset) and to log out — otherwise
            // the redirect to the change-password page would loop forever.
            $allowed = $request->routeIs('*password*', '*logout*', 'login', 'tenant.login*');

            if (! $allowed) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'You must change your password before continuing.',
                    ], 403);
                }

                return redirect()
                    ->to($this->changePasswordUrl($user))
                    ->with('warning', 'For your security, please set a new password before continuing.');
            }
        }

        return $next($request);
    }

    /** The change-password page for this user's portal. */
    private function changePasswordUrl(User $user): string
    {
        return match ((int) $user->user_type) {
            3       => route('sms.student.password'),
            2, 5, 6 => route('sms.employee.password'),
            default => route('admin.password'),
        };
    }
}
