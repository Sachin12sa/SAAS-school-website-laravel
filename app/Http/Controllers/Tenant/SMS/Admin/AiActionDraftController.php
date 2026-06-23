<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiActionDraft;
use App\Services\AI\Tools\AiToolRegistry;

/**
 * Admin inbox for AI write-actions awaiting approval (Phase 3). Approving runs
 * the action through the audited AiToolRegistry; rejecting discards it. Drafts
 * are tenant-scoped (HasTenantScope), so the route-model binding 404s on another
 * school's draft.
 */
class AiActionDraftController extends Controller
{
    public function __construct(private readonly AiToolRegistry $registry) {}

    public function index()
    {
        $drafts = AiActionDraft::with('requester')
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->paginate(20);

        return view('tenant.sms.admin.ai.action_drafts', [
            'drafts'       => $drafts,
            'header_title' => 'AI Action Approvals',
        ]);
    }

    public function approve(AiActionDraft $actionDraft)
    {
        $out = $this->registry->approveDraft($actionDraft, auth()->user());

        return back()->with(
            $out['ok'] ? 'success' : 'error',
            $out['ok'] ? 'Action approved and executed.' : ($out['error'] ?? 'Could not approve this action.')
        );
    }

    public function reject(AiActionDraft $actionDraft)
    {
        $this->registry->rejectDraft($actionDraft, auth()->user());

        return back()->with('success', 'Action rejected.');
    }
}
