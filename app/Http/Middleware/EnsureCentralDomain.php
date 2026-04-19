<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureCentralDomain
{
    /**
     * Block access to super-admin routes when requested from a tenant subdomain.
     *
     * Problem: stancl/tenancy registers web.php routes on ALL domains, so
     * yoursaas.test/superadmin AND madane.yoursaas.test/superadmin both work.
     * This causes session confusion — a super admin browsing on sss.yoursaas.test
     * is actually operating in the SSS tenant context, not the central context.
     *
     * Fix: reject the request if the host is not a configured central domain,
     * and redirect the user to the same path on the correct central domain.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $centralDomains = config('tenancy.central_domains', []);
        $host           = $request->getHost();  // e.g. "madane.yoursaas.test"

        if (in_array($host, $centralDomains)) {
            // Already on the central domain — all good
            return $next($request);
        }

        // On a tenant subdomain — redirect to the same path on the central domain
        $central  = $centralDomains[0] ?? null;

        if (! $central) {
            abort(500, 'Central domain is not configured.');
        }

        $correctUrl = $request->getScheme() . '://' . $central . $request->getRequestUri();

        return redirect($correctUrl, 301);
    }
}
