<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\ImpersonationLog;
use App\Models\ImpersonationRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
    public function start(
        Tenant               $tenant,
        Admin                $superAdmin,
        string               $reason,
        Request              $request,
        ?ImpersonationRequest $impRequest = null
    ): User {
        // Resolve the tenant admin user
        tenancy()->initialize($tenant);
        $adminUser = User::where('user_type', 1)->where('is_delete', 0)->first();
        tenancy()->end();

        if (! $adminUser) {
            throw new \RuntimeException("No admin user found for \"{$tenant->name}\". Create one first.");
        }

        // Write the audit log row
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

        // Store everything the session needs
        session([
            'impersonating' => [
                'log_id'      => $log->id,
                'request_id'  => $impRequest?->id,
                'tenant_id'   => $tenant->id,
                'tenant_name' => $tenant->name,
                'admin_guard' => 'admin',
                'admin_id'    => $superAdmin->id,
                'reason'      => $reason,
            ],
        ]);

        Auth::loginUsingId($adminUser->id);

        return $adminUser;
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
                $log->ended_at         = now();
                $log->duration_seconds = (int) $log->started_at->diffInSeconds($log->ended_at);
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
