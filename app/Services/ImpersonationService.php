<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\ImpersonationLog;
use App\Models\ImpersonationRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ImpersonationService
{
    /**
     * Start an impersonation session.
     *
     * Can be called two ways:
     *   (a) Direct entry — super admin provides a reason manually (legacy / emergency)
     *   (b) Request-based — super admin approves a school's support request
     *
     * @throws \RuntimeException  When no admin user exists for the tenant.
     */
    /**
     * Start an impersonation session.
     *
     * Returns a short-lived one-time token (stored in cache for 2 minutes).
     * The caller must redirect to the tenant's subdomain URL with this token.
     * The tenant's impersonate-entry route picks it up, destroys it, and logs in.
     *
     * This two-step approach is required because the super admin panel may be
     * served on a different subdomain than the target school, making a plain
     * Auth::loginUsingId() + relative redirect land on the wrong school.
     *
     * @throws \RuntimeException  When no admin user exists for the tenant.
     */
    public function start(
        Tenant               $tenant,
        Admin                $superAdmin,
        string               $reason,
        Request              $request,
        ?ImpersonationRequest $impRequest = null
    ): string {
        // Resolve the tenant's primary admin user
        tenancy()->initialize($tenant);
        $adminUser = User::where('user_type', 1)->where('is_delete', 0)->first();
        tenancy()->end();

        if (! $adminUser) {
            throw new \RuntimeException("No admin user found for \"{$tenant->name}\". Create one first.");
        }

        // Generate a cryptographically random one-time nonce.
        // This is stored on the log row AND embedded in the Crypt payload.
        // The entry controller verifies they match AND that nonce_used is false,
        // then immediately flips nonce_used = true — making the link single-use.
        $nonce = Str::random(40);

        // Write the permanent audit log row
        $log = ImpersonationLog::create([
            'super_admin_id'         => $superAdmin->id,
            'super_admin_name'       => $superAdmin->name,
            'tenant_id'              => $tenant->id,
            'tenant_name'            => $tenant->name,
            'impersonated_user_id'   => $adminUser->id,
            'impersonated_user_name' => $adminUser->name ?? $adminUser->username ?? 'Admin',
            'reason'                 => $reason,
            'ip_address'             => $request->ip(),
            'user_agent'             => $request->userAgent(),
            'started_at'             => now(),
            'entry_nonce'            => $nonce,
            'nonce_used'             => false,
        ]);

        // If this came from a support request, mark it approved and link the log
        if ($impRequest) {
            $impRequest->update([
                'status'                => 'approved',
                'handled_by_admin_id'   => $superAdmin->id,
                'handled_by_admin_name' => $superAdmin->name,
                'handled_at'            => now(),
                'impersonation_log_id'  => $log->id,
            ]);
        }

        // Build the payload the tenant entry route will restore.
        // We use Laravel's Crypt::encrypt() instead of cache, because
        // stancl/tenancy's CacheTenancyBootstrapper prefixes all Cache:: calls
        // with the tenant ID on subdomains — meaning a key written on the central
        // domain (yoursaas.test) would be invisible on a tenant subdomain (madane.yoursaas.test).
        // Crypt uses only the APP_KEY and is domain-agnostic.
        $payload = Crypt::encrypt([
            'user_id'    => $adminUser->id,
            'log_id'     => $log->id,
            'nonce'      => $nonce,   // one-time-use — verified and burned on entry
            'session'    => [
                'log_id'      => $log->id,
                'request_id'  => $impRequest?->id,
                'tenant_id'   => $tenant->id,
                'tenant_name' => $tenant->name,
                'admin_guard' => 'admin',
                'admin_id'    => $superAdmin->id,
                'reason'      => $reason,
            ],
            'message'    => "You are now impersonating \"{$tenant->name}\". All actions are logged.",
            'expires_at' => now()->addSeconds(120)->timestamp,
        ]);

        // URL-encode so it survives as a query-string parameter
        return urlencode($payload);
    }

    /**
     * End an impersonation session — stamps the log and marks the request completed.
     */
    public function end(Request $request): ?array
    {
        $data = session('impersonating');

        if (! $data) {
            return null;
        }

        // Close the audit log row
        if (! empty($data['log_id'])) {
            $log = ImpersonationLog::find($data['log_id']);
            if ($log && is_null($log->ended_at)) {
                $endedAt = now();
                $startedAt = $log->started_at;

                $log->ended_at = $endedAt;
                $log->duration_seconds = $startedAt
                    ? max(0, $endedAt->getTimestamp() - $startedAt->getTimestamp())
                    : 0;
                $log->save();
            }
        }

        // Mark the originating support request as completed
        if (! empty($data['request_id'])) {
            ImpersonationRequest::where('id', $data['request_id'])
                ->where('status', 'approved')
                ->update(['status' => 'completed']);
        }

        Auth::logout();
        $request->session()->forget('impersonating');
        $request->session()->regenerate();

        return $data;
    }
}
