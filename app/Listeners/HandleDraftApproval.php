<?php

namespace App\Listeners;

use App\Events\DraftApproved;
use App\Models\AiGeneratedDraft;
use App\Models\NoticeBoardMessageModel;
use App\Models\NoticeBoardModel;
use App\Models\User;
use App\Services\NoticeBoardNotificationService;
use App\Services\Sms\SmsGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Queued listener — routes an approved AI draft to the correct feature handler.
 *
 * Workflow:
 *   pending → [admin approves] → approved → DraftApproved fires
 *   → this listener → published | sent
 *
 * Tenant context: the listener initialises tenancy via the draft's tenant_id
 * so it runs cleanly on the queue worker (which has no per-request tenant scope).
 *
 * Queue: runs on the default queue. For high-volume schools, pin to a
 * dedicated 'ai' queue: public string $queue = 'ai';
 */
class HandleDraftApproval implements ShouldQueue
{
    /** Retry once on transient failures (network, DB deadlock). */
    public int $tries = 2;

    /** Back off 30 s before the retry. */
    public int $backoff = 30;

    // ── Entry point ───────────────────────────────────────────────────────────

    public function handle(DraftApproved $event): void
    {
        $draft = $event->draft;

        // Guard: only act on approved drafts (idempotent re-dispatch safety).
        if (! $draft->isApproved()) {
            Log::warning('HandleDraftApproval: draft is not in approved state — skipping.', [
                'draft_id' => $draft->id,
                'status'   => $draft->status,
            ]);
            return;
        }

        // Initialise tenant context so HasTenantScope models resolve correctly.
        if ($draft->tenant_id) {
            tenancy()->initialize($draft->tenant_id);
        }

        Log::info('HandleDraftApproval: processing approved draft.', [
            'draft_id'   => $draft->id,
            'draft_type' => $draft->draft_type,
            'feature'    => $draft->feature_key,
            'tenant_id'  => $draft->tenant_id,
        ]);

        match ($draft->draft_type) {
            'notice'        => $this->handleNotice($draft),
            'sms'           => $this->handleSms($draft),
            'homework'      => $this->handleHomework($draft),
            'report_remark' => $this->handleReportRemark($draft),
            default         => $this->handleUnknown($draft),
        };

        // Always end the tenant context after processing.
        if ($draft->tenant_id) {
            tenancy()->end();
        }
    }

    // ── Feature handlers ──────────────────────────────────────────────────────

    /**
     * Notice draft approved → publish to the notice board + dispatch push notifications.
     *
     * prompt_context['audience'] is expected to be an array of user_type ints, e.g. [1,2,3,4].
     * Mirrors the logic in AiNoticeController::approve() so this queued path
     * produces identical results to the synchronous web approval.
     */
    private function handleNotice(AiGeneratedDraft $draft): void
    {
        try {
            // Resolve audience: default to all roles if not specified
            $audienceIds = array_map(
                'intval',
                (array) ($draft->prompt_context['audience'] ?? [1, 2, 3, 4])
            );

            // Create the notice board record
            $notice = NoticeBoardModel::create([
                'tenant_id'    => $draft->tenant_id,
                'title'        => $draft->title,
                'message'      => $draft->generated_content,
                'notice_date'  => now()->toDateString(),
                'publish_date' => now()->toDateString(),
                'is_delete'    => 0,
                'created_by'   => $draft->user_id,
            ]);

            // Create per-role recipient rows
            foreach ($audienceIds as $userType) {
                NoticeBoardMessageModel::create([
                    'notice_board_id' => $notice->id,
                    'message_to'      => $userType,
                ]);
            }

            // Dispatch bell + FCM push notifications (same as web approval path)
            app(NoticeBoardNotificationService::class)->dispatch($notice, $audienceIds);

            // Mark the draft as published
            $draft->update([
                'status'      => 'published',
                'approved_at' => now(),
            ]);

            Log::info('HandleDraftApproval[notice]: notice published.', [
                'draft_id'  => $draft->id,
                'notice_id' => $notice->id,
                'audience'  => $audienceIds,
            ]);

        } catch (\Throwable $e) {
            Log::error('HandleDraftApproval[notice]: failed to publish notice.', [
                'draft_id' => $draft->id,
                'error'    => $e->getMessage(),
            ]);
            throw $e; // re-throw so the queue retries
        }
    }

    /**
     * SMS draft approved → bulk-send to all users matching the audience.
     *
     * prompt_context['audience'] is expected to be an array of strings:
     *   ['Admin', 'Employee', 'Student', 'Parent']
     * These map to user_type values 1–4.
     *
     * Uses chunked queries to avoid loading thousands of users into memory.
     */
    private function handleSms(AiGeneratedDraft $draft): void
    {
        try {
            $audienceLabels = (array) ($draft->prompt_context['audience'] ?? ['Employee', 'Student', 'Parent']);

            // Map audience string labels to user_type integers
            $typeMap   = ['Admin' => 1, 'Employee' => 2, 'Student' => 3, 'Parent' => 4];
            $userTypes = array_values(array_filter(
                array_map(fn ($a) => $typeMap[$a] ?? null, $audienceLabels)
            ));

            if (empty($userTypes)) {
                Log::warning('HandleDraftApproval[sms]: no user types resolved — marking sent.', [
                    'draft_id' => $draft->id,
                    'audience' => $audienceLabels,
                ]);
                $draft->update(['status' => 'sent']);
                return;
            }

            $message = $draft->generated_content;
            $sms     = app(SmsGateway::class);
            $sent    = 0;
            $failed  = 0;

            // Chunk through recipients to avoid memory exhaustion on large schools
            User::whereIn('user_type', $userTypes)
                ->where('is_delete', 0)
                ->whereNotNull('mobile_number')
                ->where('mobile_number', '!=', '')
                ->select('id', 'mobile_number')
                ->chunk(100, function ($users) use ($sms, $message, &$sent, &$failed) {
                    foreach ($users as $user) {
                        try {
                            $sms->send($user->mobile_number, $message);
                            $sent++;
                        } catch (\Throwable $e) {
                            $failed++;
                            Log::warning('HandleDraftApproval[sms]: send failed.', [
                                'user_id' => $user->id,
                                'error'   => $e->getMessage(),
                            ]);
                        }
                    }
                });

            $draft->update(['status' => 'sent']);

            Log::info("HandleDraftApproval[sms]: bulk send complete.", [
                'draft_id' => $draft->id,
                'sent'     => $sent,
                'failed'   => $failed,
            ]);

        } catch (\Throwable $e) {
            Log::error('HandleDraftApproval[sms]: bulk send failed.', [
                'draft_id' => $draft->id,
                'error'    => $e->getMessage(),
            ]);
            throw $e; // re-throw so the queue retries
        }
    }

    /**
     * Homework draft approved → create the homework record.
     *
     * TODO: Homework Generator feature
     *   HomeworkService::createFromDraft($draft);
     *   $draft->update(['status' => 'published']);
     */
    private function handleHomework(AiGeneratedDraft $draft): void
    {
        Log::info('HandleDraftApproval[homework]: draft ready — stub awaiting Homework feature.', [
            'draft_id' => $draft->id,
        ]);

        $draft->update(['status' => 'published']);
    }

    /**
     * Report remark draft approved → write into the marks register.
     *
     * TODO: Report Remark Generator feature
     *   ReportRemarkService::applyFromDraft($draft);
     *   $draft->update(['status' => 'published']);
     */
    private function handleReportRemark(AiGeneratedDraft $draft): void
    {
        Log::info('HandleDraftApproval[report_remark]: draft ready — stub awaiting Remark feature.', [
            'draft_id' => $draft->id,
        ]);

        $draft->update(['status' => 'published']);
    }

    /** Catch-all for unrecognised draft types — log and leave status unchanged. */
    private function handleUnknown(AiGeneratedDraft $draft): void
    {
        Log::warning('HandleDraftApproval: unrecognised draft_type — no handler registered.', [
            'draft_id'   => $draft->id,
            'draft_type' => $draft->draft_type,
        ]);
    }

    // ── Queue failure hook ────────────────────────────────────────────────────

    /**
     * Called after all retries are exhausted.
     * Expire the draft so the admin knows to retry manually.
     */
    public function failed(DraftApproved $event, \Throwable $exception): void
    {
        Log::error('HandleDraftApproval: all retries exhausted — expiring draft.', [
            'draft_id' => $event->draft->id,
            'error'    => $exception->getMessage(),
        ]);

        $event->draft->update(['status' => 'expired']);

        if ($event->draft->tenant_id) {
            tenancy()->end();
        }
    }
}
