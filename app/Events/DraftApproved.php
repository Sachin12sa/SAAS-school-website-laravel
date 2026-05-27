<?php

namespace App\Events;

use App\Models\AiGeneratedDraft;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an admin approves an AI-generated draft.
 *
 * Fire this event from whatever controller action handles the approval —
 * the listener takes it from there without the controller knowing anything
 * about what "approval" actually means for each feature.
 *
 * Usage (in a controller):
 *
 *   $draft->update([
 *       'status'      => 'approved',
 *       'approved_by' => Auth::id(),
 *       'approved_at' => now(),
 *   ]);
 *   DraftApproved::dispatch($draft);
 *
 * Listener: HandleDraftApproval (queued)
 * Routes by $draft->draft_type → 'notice' | 'sms' | 'homework' | 'report_remark'
 */
class DraftApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly AiGeneratedDraft $draft,
    ) {}
}
