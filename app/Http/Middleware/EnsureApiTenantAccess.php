<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mobile-API counterpart of EnsureUserBelongsToTenant.
 *
 * Sanctum personal access tokens live in a single central table, so the same
 * Bearer token is structurally valid on every school's subdomain. Without an
 * explicit ownership check, a token minted for school A is accepted on
 * school B's API and — depending on the endpoint — could read school B data.
 *
 * Runs AFTER 'auth:sanctum'. Two guarantees:
 *   1. Tenancy MUST be initialized (rejects unknown / unresolved subdomains).
 *   2. The authenticated user's tenant_id MUST equal the current tenant.
 *
 * Any failure returns 401 JSON and revokes the presented token so a leaked or
 * misused token cannot be retried against other schools.
 */
class EnsureApiTenantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // A tenant-scoped API request that somehow has no tenant context
        // (unknown subdomain, central domain) must never run unscoped queries.
        if (! function_exists('tenant') || ! tenant()) {
            return $this->reject($request, 'No school context for this request.');
        }

        $user = Auth::user();

        if (! $user) {
            return $this->reject($request, 'Unauthenticated.');
        }

        if ((string) $user->tenant_id !== (string) tenant('id')) {
            Log::warning('Cross-tenant API token use blocked', [
                'user_id'        => $user->id,
                'user_tenant_id' => $user->tenant_id,
                'current_tenant' => tenant('id'),
                'ip'             => $request->ip(),
                'url'            => $request->fullUrl(),
            ]);

            // Revoke the token that was presented on the wrong school.
            $token = $user->currentAccessToken();
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }

            return $this->reject($request, 'This token is not valid for this school.');
        }

        return $next($request);
    }

    private function reject(Request $request, string $message): Response
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 401);
    }
}
