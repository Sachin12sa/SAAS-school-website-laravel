<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;

/**
 * Decides what a school's public subdomain serves.
 *
 *   • Full website     → plan includes the `website` feature AND the admin
 *                        published it (cms_frontend = 'enabled').
 *   • One-page landing → every other case: a branded, auto-generated single
 *                        page built from the school's own details. Never a
 *                        dead end — it always links to the portal login.
 *
 * Auth routes (login, logout, password reset) are always allowed through
 * so the school admin can still log in to configure the site.
 */
class EnsureWebsitePublished
{
    public function handle(Request $request, Closure $next): mixed
    {
        $tenant = tenant();

        if (! $tenant) {
            return $next($request);
        }

        $websiteLive = $tenant->hasFeature('website')
            && SiteSetting::get('cms_frontend', 'disabled') === 'enabled';

        // Full website is live → serve it.
        if ($websiteLive) {
            return $next($request);
        }

        // Otherwise show the branded one-page landing (a real page, HTTP 200).
        return response()->view('tenant.errors.website-offline', [
            'reason'     => $tenant->hasFeature('website') ? 'unpublished' : 'plan',
            'schoolName' => SiteSetting::get('school_name', $tenant->name ?? 'Our School'),
        ], 200);
    }
}
