<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Per-tenant idle session timeout (School Settings → Security →
 * session_timeout_minutes). Opt-in: when the setting is unset/0 this middleware
 * does nothing, so default behaviour (config session lifetime) is unchanged.
 *
 * When configured, an authenticated user idle for longer than the limit is
 * logged out and bounced to the login page.
 */
class EnforceSessionTimeout
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check() || ! $request->hasSession()) {
            return $next($request);
        }

        $minutes = 0;
        try {
            $minutes = (int) SiteSetting::get('session_timeout_minutes', 0);
        } catch (\Throwable) {
            $minutes = 0;
        }

        if ($minutes >= 1) {
            $session = $request->session();
            $last    = (int) $session->get('last_activity_at', 0);
            $now     = now()->getTimestamp();

            if ($last > 0 && ($now - $last) > $minutes * 60) {
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();

                $isCentral = in_array($request->getHost(), config('tenancy.central_domains', []), true);
                $loginUrl  = $isCentral ? route('login') : $request->getSchemeAndHttpHost() . '/login';

                return redirect()->to($loginUrl)
                    ->with('error', 'Your session timed out due to inactivity. Please sign in again.');
            }

            $session->put('last_activity_at', $now);
        }

        return $next($request);
    }
}
