<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SmartTriggerDraft;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
        private readonly SmsGateway      $sms,
        private readonly FirebaseService $firebase,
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

    /**
     * Send the message for a draft.
     * Respects the channel (sms / email / both). Returns true if at least one channel succeeded.
     */
    private function doSend(SmartTriggerDraft $draft): bool
    {
        $channel = $draft->channel ?? 'sms';
        $ok      = false;

        // ── SMS ──────────────────────────────────────────────────────────────
        if (in_array($channel, ['sms', 'both'], true)) {
            $phone = $draft->recipient_phone;

            if (empty($phone)) {
                Log::warning('SmartTriggerInbox: no phone for SMS draft', ['draft_id' => $draft->id]);
                if ($channel === 'sms') {
                    $draft->update(['status' => 'failed']);
                    return false;
                }
                // fall through to email if channel=both
            } else {
                try {
                    $this->sms->send($phone, $draft->drafted_message);
                    $ok = true;
                } catch (\Throwable $e) {
                    Log::error('SmartTriggerInbox: SMS send failed', [
                        'draft_id' => $draft->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        // ── Email ─────────────────────────────────────────────────────────────
        if (in_array($channel, ['email', 'both'], true)) {
            // Look up the parent's email address
            $email = null;
            if ($draft->parent_id) {
                $email = \App\Models\User::find($draft->parent_id)?->email;
            }

            if (empty($email)) {
                Log::warning('SmartTriggerInbox: no email for draft', ['draft_id' => $draft->id]);
            } else {
                try {
                    $schoolName = SiteSetting::get('school_name', 'School');
                    Mail::raw($draft->drafted_message, function ($message) use ($email, $schoolName, $draft) {
                        $message->to($email, $draft->recipient_name ?? null)
                                ->subject("[{$schoolName}] Important Notice");
                    });
                    $ok = true;
                } catch (\Throwable $e) {
                    Log::error('SmartTriggerInbox: Email send failed', [
                        'draft_id' => $draft->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        // ── FCM push (parallel to SMS/email — non-blocking) ──────────────────
        // Fire a push regardless of the draft's channel setting so parents
        // who are on mobile always get an instant alert alongside SMS/email.
        $this->pushToParent($draft);

        $draft->update([
            'status'  => $ok ? 'sent' : 'failed',
            'sent_at' => $ok ? now() : null,
        ]);

        return $ok;
    }

    /**
     * Send an FCM push notification to the parent associated with the draft.
     * Silently swallowed — a missing FCM token or Firebase config never fails the send.
     */
    private function pushToParent(SmartTriggerDraft $draft): void
    {
        if (! $draft->parent_id || ! $this->firebase->isConfigured()) {
            return;
        }

        try {
            $parent = User::find($draft->parent_id);
            if (! $parent || empty($parent->fcm_token)) {
                return;
            }

            $schoolName = SiteSetting::get('school_name', 'School');
            $trigger    = $draft->trigger;
            $typeLookup = [
                'absence_streak'  => ['🚨 Attendance Alert',  'shikshara://attendance'],
                'fee_overdue'     => ['💰 Fee Reminder',       'shikshara://fees'],
                'attendance_low'  => ['📋 Attendance Warning', 'shikshara://attendance'],
            ];

            [$title, $deepLink] = $typeLookup[$trigger?->trigger_type ?? '']
                ?? ["{$schoolName} — Notice", 'shikshara://dashboard'];

            $this->firebase->send(
                token: $parent->fcm_token,
                title: $title,
                body:  mb_substr(strip_tags($draft->drafted_message), 0, 120),
                data:  [
                    'type'       => 'smart_trigger',
                    'trigger_id' => (string) ($draft->trigger_id ?? ''),
                    'student_id' => (string) ($draft->student_id ?? ''),
                    'deep_link'  => $deepLink,
                ],
            );
        } catch (\Throwable $e) {
            Log::debug('[SmartTrigger] FCM push failed (non-fatal)', ['error' => $e->getMessage()]);
        }
    }
}
