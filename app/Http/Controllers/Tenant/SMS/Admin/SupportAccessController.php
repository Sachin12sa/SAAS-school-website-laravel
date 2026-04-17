<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpersonationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * School Admin → Support Access Requests
 *
 * The school admin uses this to invite the super admin into their tenant
 * for troubleshooting. The super admin cannot enter without an approved request
 * (or emergency direct entry from the super admin panel).
 */
class SupportAccessController extends Controller
{
    /** Show the request form + history of past requests for this tenant */
    public function index()
    {
        $requests = ImpersonationRequest::forTenant(tenant('id'))
            ->orderByDesc('created_at')
            ->paginate(10);

        // Auto-expire stale pending requests
        ImpersonationRequest::forTenant(tenant('id'))
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $hasPending = ImpersonationRequest::forTenant(tenant('id'))
            ->pending()
            ->exists();

        return view('tenant.sms.admin.support-access.index', compact('requests', 'hasPending'));
    }

    /** Store a new support request */
    public function store(Request $request)
    {
        $request->validate([
            'issue_title'       => ['required', 'string', 'min:5', 'max:150'],
            'issue_description' => ['required', 'string', 'min:20', 'max:2000'],
        ], [
            'issue_title.required'       => 'Please give your issue a short title.',
            'issue_title.min'            => 'Title must be at least 5 characters.',
            'issue_description.required' => 'Please describe the issue so support can help faster.',
            'issue_description.min'      => 'Description must be at least 20 characters — be specific.',
        ]);

        // Prevent duplicate pending requests from the same school
        $alreadyPending = ImpersonationRequest::forTenant(tenant('id'))
            ->pending()
            ->exists();

        if ($alreadyPending) {
            return back()->with('error', 'You already have a pending support request. Wait for it to be handled or cancel it first.');
        }

        $user = Auth::user();

        ImpersonationRequest::create([
            'tenant_id'              => tenant('id'),
            'tenant_name'            => tenant('name'),
            'requested_by_user_id'   => $user->id,
            'requested_by_name'      => $user->name ?? $user->username ?? 'Admin',
            'issue_title'            => $request->issue_title,
            'issue_description'      => $request->issue_description,
            'status'                 => 'pending',
            'expires_at'             => now()->addHours(24),
        ]);

        return back()->with('success', 'Support request submitted. The platform team will review it shortly — you\'ll see the status update here.');
    }

    /** Cancel a pending request (only the school admin can do this) */
    public function cancel(ImpersonationRequest $impersonationRequest)
    {
        // Only allow cancelling requests belonging to this tenant
        abort_unless($impersonationRequest->tenant_id === tenant('id'), 403);
        abort_unless($impersonationRequest->isPending(), 422);

        $impersonationRequest->update(['status' => 'expired']);

        return back()->with('success', 'Support request cancelled.');
    }
}
