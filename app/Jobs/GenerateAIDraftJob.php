<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\AI\AIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Queued job for bulk / background AI draft generation.
 *
 * Use this whenever you need to generate AI content outside an HTTP request:
 *   - Batch report remarks for an entire class
 *   - Overnight homework suggestions for next week
 *   - Scheduled newsletter drafts
 *
 * The job initialises the tenant context itself so it can run on any queue
 * worker regardless of the HTTP domain it was dispatched from.
 *
 * Usage:
 *
 *   GenerateAIDraftJob::dispatch(
 *       tenantId:     tenant('id'),
 *       featureKey:   AIFeatures::REPORT_REMARKS,
 *       promptClass:  ReportRemarkPrompt::class,
 *       context:      ['student_id' => 42, 'grade' => 'A', 'subject' => 'Math'],
 *       draftType:    'report_remark',
 *       title:        "Remark — {$student->name} — {$subject}",
 *       promptContext:['student_id' => 42],
 *       userId:       Auth::id(),
 *   );
 *
 * For large batches, dispatch inside a Laravel Bus batch:
 *
 *   Bus::batch($jobs)->name('Report Remarks — Class 8')->dispatch();
 */
class GenerateAIDraftJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Retry once on transient failures (API timeout, brief DB lock). */
    public int $tries = 2;

    /** Wait 30 s before the retry. */
    public int $backoff = 30;

    /** Kill the job if Claude hasn't responded in 90 s. */
    public int $timeout = 90;

    /**
     * @param  string      $tenantId      Tenant ULID — used to re-initialise tenancy on the worker.
     * @param  string      $featureKey    One of the AIFeatures constants.
     * @param  string      $promptClass   Fully qualified class name implementing PromptInterface.
     * @param  array       $context       Passed verbatim to $prompt->user($context).
     * @param  string      $draftType     'notice' | 'sms' | 'homework' | 'report_remark' | …
     * @param  string      $title         Human-readable title shown in the draft list UI.
     * @param  array       $promptContext Stored on the draft for later regeneration.
     * @param  int|null    $userId        User who triggered the batch (for the audit log).
     */
    public function __construct(
        private readonly string $tenantId,
        private readonly string $featureKey,
        private readonly string $promptClass,
        private readonly array  $context,
        private readonly string $draftType,
        private readonly string $title,
        private readonly array  $promptContext = [],
        private readonly ?int   $userId = null,
    ) {}

    // ── Job entry point ───────────────────────────────────────────────────────

    public function handle(AIService $aiService): void
    {
        $this->initTenant();

        try {
            $prompt = new ($this->promptClass)();

            ['response' => $response] = $aiService->generateAndSaveDraft(
                featureKey:    $this->featureKey,
                prompt:        $prompt,
                context:       $this->context,
                draftType:     $this->draftType,
                title:         $this->title,
                promptContext: $this->promptContext,
                userId:        $this->userId,
            );

            if (! $response->success) {
                // Logged inside AIService already — just fail the job so the
                // retry fires and the failed() hook handles the final failure.
                throw new \RuntimeException('AIService returned failure: ' . $response->error);
            }

            Log::info('GenerateAIDraftJob: success.', [
                'tenant_id'    => $this->tenantId,
                'feature_key'  => $this->featureKey,
                'draft_type'   => $this->draftType,
                'model'        => $response->model,
                'tokens'       => $response->totalTokens(),
            ]);

        } finally {
            $this->endTenant();
        }
    }

    // ── Queue failure hook ────────────────────────────────────────────────────

    public function failed(\Throwable $exception): void
    {
        Log::error('GenerateAIDraftJob: all retries exhausted.', [
            'tenant_id'   => $this->tenantId,
            'feature_key' => $this->featureKey,
            'draft_type'  => $this->draftType,
            'error'       => $exception->getMessage(),
        ]);
    }

    // ── Tenancy helpers ───────────────────────────────────────────────────────

    private function initTenant(): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            throw new \RuntimeException("GenerateAIDraftJob: tenant [{$this->tenantId}] not found.");
        }

        tenancy()->initialize($tenant);
    }

    private function endTenant(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
}
