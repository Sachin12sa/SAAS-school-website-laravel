<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmartTriggerDraft;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Smart Trigger AI Inbox — review and send drafted messages.
 *
 * Routes (all under admin group, check_feature:smart_triggers):
 *   GET    smart-triggers/inbox              → index()
 *   POST   smart-triggers/inbox/bulk-send   → bulkSend()
 *   GET    smart-triggers/inbox/{d}/edit    → edit()
 *   PATCH  smart-triggers/inbox/{d}         → update()
 *   PATCH  smart-triggers/inbox/{d}/send    → send()
 *   PATCH  smart-triggers/inbox/{d}/dismiss → dismiss()
 */
class SmartTriggerInboxController extends Controller
{
    public function __construct(
        private readonly SmsGateway $sms,
    ) {}

    // ── Inbox list ────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $filterType   = $request->get('type');
        $filterStatus = $request->get('status', 'pending');

        $drafts = SmartTriggerDraft::with(['trigger', 'student'])
            ->when($filterStatus, fn ($q) => $q->where('status', $filterStatus))
            ->when($filterType, fn ($q) => $q->whereHas(
                'trigger', fn ($tq) => $tq->where('trigger_type', $filterType)
            ))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $pendingCount  = SmartTriggerDraft::pending()->count();
        $triggerTypes  = \App\Models\SmartTrigger::TYPES;

        return view('tenant.sms.admin.smart-triggers.inbox', compact(
            'drafts', 'pendingCount', 'filterType', 'filterStatus', 'triggerTypes'
        ));
    }

    // ── Send one draft ────────────────────────────────────────────────────────

    public function send(SmartTriggerDraft $draft)
    {
        abort_unless($draft->tenant_id === tenant('id'), 404);
        abort_unless($draft->status === 'pending', 422, 'This draft has already been processed.');

        $this->doSend($draft);

        return back()->with('success', "Message sent to {$draft->recipient_name}.");
    }

    // ── Dismiss one draft ─────────────────────────────────────────────────────

    public function dismiss(SmartTriggerDraft $draft)
    {
        abort_unless($draft->tenant_id === tenant('id'), 404);
        abort_unless($draft->status === 'pending', 422, 'This draft has already been processed.');

        $draft->update([
            'status'        => 'dismissed',
            'dismissed_at'  => now(),
        ]);

        return back()->with('success', 'Draft dismissed.');
    }

    // ── Bulk send selected drafts ─────────────────────────────────────────────

    public function bulkSend(Request $request)
    {
        $request->validate([
            'draft_ids'   => ['required', 'array', 'min:1'],
            'draft_ids.*' => ['integer'],
        ]);

        $drafts = SmartTriggerDraft::whereIn('id', $request->draft_ids)
            ->where('tenant_id', tenant('id'))
            ->where('status', 'pending')
            ->get();

        $sent   = 0;
        $failed = 0;

        foreach ($drafts as $draft) {
            $ok = $this->doSend($draft);
            $ok ? $sent++ : $failed++;
        }

        $msg = "{$sent} message(s) sent.";
        if ($failed > 0) {
            $msg .= " {$failed} failed (no phone number) — check recipient phones.";
        }

        return back()->with('success', $msg);
    }

    // ── Edit message before sending ───────────────────────────────────────────

    public function edit(SmartTriggerDraft $draft)
    {
        abort_unless($draft->tenant_id === tenant('id'), 404);
        abort_unless($draft->status === 'pending', 422, 'This draft has already been processed.');

        return view('tenant.sms.admin.smart-triggers.draft-edit', compact('draft'));
    }

    public function update(Request $request, SmartTriggerDraft $draft)
    {
        abort_unless($draft->tenant_id === tenant('id'), 404);
        abort_unless($draft->status === 'pending', 422, 'This draft has already been processed.');

        $request->validate([
            'drafted_message'  => ['required', 'string', 'min:5', 'max:1000'],
            'recipient_phone'  => ['nullable', 'string', 'max:20'],
        ]);

        $draft->update([
            'drafted_message' => trim($request->drafted_message),
            'recipient_phone' => $request->recipient_phone ?: $draft->recipient_phone,
        ]);

        return redirect()
            ->route('admin.smart-triggers.inbox.index')
            ->with('success', 'Draft updated.');
    }

    // ── Private ───────────────────────────────────────────────────────────────

    /** Send the SMS for a draft. Returns true on success. */
    private function doSend(SmartTriggerDraft $draft): bool
    {
        $phone = $draft->recipient_phone;

        if (empty($phone)) {
            $draft->update(['status' => 'failed']);
            Log::warning('SmartTriggerInbox: no phone for draft', ['draft_id' => $draft->id]);
            return false;
        }

        try {
            $this->sms->send($phone, $draft->drafted_message);

            $draft->update([
                'status'  => 'sent',
                'sent_at' => now(),
            ]);

            return true;
        } catch (\Throwable $e) {
            $draft->update(['status' => 'failed']);
            Log::error('SmartTriggerInbox: SMS send failed', [
                'draft_id' => $draft->id,
                'error'    => $e->getMessage(),
            ]);
            return false;
        }
    }
}
