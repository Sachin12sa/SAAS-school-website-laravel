<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;

/**
 * Guards the public school website.
 *
 * Blocks public visitors when EITHER condition is true:
 *   (a) The school's plan does not include the `website` feature, OR
 *   (b) The school admin has not yet enabled the site (cms_frontend ≠ 'enabled')
 *
 * Auth routes (login, logout, password reset) are always allowed through
 * so the school admin can still log in to configure and publish.
 */
class EnsureWebsitePublished
{
    public function handle(Request $request, Closure $next): mixed
    {
        $tenant = tenant();

        if (! $tenant) {
            return $next($request);
        }

        // ── Plan does not include website feature ─────────────────────────────
        if (! $tenant->hasFeature('website')) {
            return response()->view('tenant.errors.website-offline', [
                'reason'    => 'plan',
                'schoolName'=> SiteSetting::get('school_name', $tenant->name ?? 'This school'),
            ], 404);
        }

        // ── Admin has not published the site yet ──────────────────────────────
        if (SiteSetting::get('cms_frontend', 'disabled') !== 'enabled') {
            return response()->view('tenant.errors.website-offline', [
                'reason'    => 'unpublished',
                'schoolName'=> SiteSetting::get('school_name', $tenant->name ?? 'This school'),
            ], 404);
        }

        return $next($request);
    }
}
