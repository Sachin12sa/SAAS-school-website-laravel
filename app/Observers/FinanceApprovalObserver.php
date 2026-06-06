<?php

namespace App\Observers;

use App\Models\BookIssue;
use App\Models\FinanceApprovalRequest;
use App\Models\User;
use App\Services\LibraryService;

/**
 * Fires when a FinanceApprovalRequest is updated.
 * Completes the downstream action when Finance approves or rejects.
 *
 * Currently handles:
 *   request_type = 'library_fine_waiver' → sets book_issues.fine_status = 'waived'
 */
class FinanceApprovalObserver
{
    public function updated(FinanceApprovalRequest $request): void
    {
        // Only act when status just changed to approved or rejected
        if (! $request->wasChanged('status')) return;

        match ($request->request_type) {
            'library_fine_waiver' => $this->handleLibraryWaiver($request),
            default               => null,
        };
    }

    private function handleLibraryWaiver(FinanceApprovalRequest $request): void
    {
        $issue = BookIssue::find($request->source_id);
        if (! $issue) return;

        if ($request->status === 'approved') {
            $approver = $request->reviewedBy?->name ?? 'Finance';

            // BUG FIX: Waiver was never completed — fine_status stayed 'unpaid' forever
            app(LibraryService::class)->completeWaiver($issue->id, $approver);

        } elseif ($request->status === 'rejected') {
            // Just add a note so librarian knows it was rejected
            \DB::table('book_issues')->where('id', $issue->id)->update([
                'fine_note'  => 'Waiver rejected by Finance. Fine remains unpaid.',
                'updated_at' => now(),
            ]);
        }
    }
}
