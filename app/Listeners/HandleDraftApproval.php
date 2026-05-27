<?php

namespace App\Listeners;

use App\Events\DraftApproved;
use App\Models\AiGeneratedDraft;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Queued listener — routes an approved AI draft to the correct feature handler.
 *
 * Workflow:
 *   pending → [admin approves] → approved → DraftApproved fires
 *   → this listener → published | sent
 *
 * Each private handler is a stub until the feature module is built.
 * When a feature is added (e.g. Step 13: Notice Generator), fill in
 * the matching handler method — nothing else changes.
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
    }

    // ── Feature handlers ──────────────────────────────────────────────────────
    // Each method is a stub. Replace the Log::info() line with real logic
    // when the feature module is implemented.

    /**
     * Notice draft approved → publish to the notice board.
     *
     * TODO: Step 13 — AI Notice Generator
     *   NoticeBoardModel::createFromDraft($draft);
     *   $draft->update(['status' => 'published']);
     */
    private function handleNotice(AiGeneratedDraft $draft): void
    {
        // ── Step 13 will fill this in ─────────────────────────────────────────
        // When NoticeService::publishDraft($draft) is ready, call it here and
        // change status to 'published'.
        Log::info('HandleDraftApproval[notice]: draft ready — stub awaiting Step 13.', [
            'draft_id' => $draft->id,
        ]);

        // Placeholder: mark published so the UI shows progress.
        $draft->update(['status' => 'published']);
    }

    /**
     * SMS draft approved → send via the SMS gateway.
     *
     * TODO: SMS Generator feature
     *   SmsService::sendFromDraft($draft);
     *   $draft->update(['status' => 'sent']);
     */
    private function handleSms(AiGeneratedDraft $draft): void
    {
        Log::info('HandleDraftApproval[sms]: draft ready — stub awaiting SMS feature.', [
            'draft_id' => $draft->id,
        ]);

        $draft->update(['status' => 'sent']);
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
    }
}
