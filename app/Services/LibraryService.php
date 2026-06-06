<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * LibraryService
 *
 * Central business-logic layer for the library module.
 * All rules enforced here; controller only validates HTTP input and delegates.
 *
 * School-configurable settings (stored in site_settings):
 *   library_default_loan_days    → default borrow period (default: 14)
 *   library_max_books_per_member → max simultaneous loans (default: 3, 0 = unlimited)
 *   library_block_on_unpaid_fine → block new loans if unpaid fines exist (default: true)
 *   library_max_renewals         → max renewal count per issue (default: 2, 0 = unlimited)
 *   library_default_fine_per_day → default fine rate if not set on book (default: 5)
 */
class LibraryService
{
    // ── Settings ──────────────────────────────────────────────────────────────

    public function setting(string $key, mixed $default = null): mixed
    {
        return SiteSetting::get("library_{$key}", $default);
    }

    public function defaultLoanDays(): int
    {
        return (int) $this->setting('default_loan_days', 14);
    }

    public function maxBooksPerMember(): int
    {
        return (int) $this->setting('max_books_per_member', 3);
    }

    public function blockOnUnpaidFine(): bool
    {
        return (bool) $this->setting('block_on_unpaid_fine', true);
    }

    public function maxRenewals(): int
    {
        return (int) $this->setting('max_renewals', 2);
    }

    public function defaultFinePerDay(): int
    {
        return (int) $this->setting('default_fine_per_day', 5);
    }

    // ── Issue Eligibility Checks ──────────────────────────────────────────────

    /**
     * Returns an error message string if the member is not eligible to borrow,
     * or null if they are eligible.
     */
    public function checkMemberEligibility(User $member): ?string
    {
        // Block on unpaid fines
        if ($this->blockOnUnpaidFine()) {
            $unpaidFines = BookIssue::where('member_id', $member->id)
                ->where('fine_status', 'unpaid')
                ->where('is_delete', 0)
                ->sum('fine_amount');

            if ($unpaidFines > 0) {
                return "Member has unpaid library fines of Rs." . number_format($unpaidFines, 2) . ". Clear fines before borrowing.";
            }
        }

        // Check maximum concurrent books
        $maxBooks = $this->maxBooksPerMember();
        if ($maxBooks > 0) {
            $activeCount = BookIssue::where('member_id', $member->id)
                ->whereIn('status', ['issued', 'overdue'])
                ->where('is_delete', 0)
                ->count();

            if ($activeCount >= $maxBooks) {
                return "Member has reached the maximum of {$maxBooks} book(s) on loan. Return a book first.";
            }
        }

        return null;
    }

    // ── Issue a Book (atomic) ─────────────────────────────────────────────────

    /**
     * Issue a book to a member. Atomically checks availability and creates the record.
     *
     * @throws \RuntimeException on business-rule violation
     */
    public function issueBook(
        int    $bookId,
        User   $member,
        string $issueDate,
        string $dueDate,
        ?int   $finePerDay = null,
        ?string $note = null
    ): BookIssue {
        // Member eligibility
        $eligErr = $this->checkMemberEligibility($member);
        if ($eligErr) throw new \RuntimeException($eligErr);

        return DB::transaction(function () use ($bookId, $member, $issueDate, $dueDate, $finePerDay, $note) {
            // Pessimistic lock prevents race condition (Bug 1 fix)
            $book = Book::lockForUpdate()->findOrFail($bookId);

            if ($book->available <= 0) {
                throw new \RuntimeException('No copies available for "' . $book->title . '".');
            }

            // Duplicate check: same member + book + active
            $alreadyHas = BookIssue::where('book_id', $bookId)
                ->where('member_id', $member->id)
                ->whereIn('status', ['issued', 'overdue'])
                ->where('is_delete', 0)
                ->exists();

            if ($alreadyHas) {
                throw new \RuntimeException('This member already has this book on loan.');
            }

            $rate = $finePerDay ?? $book->fine_per_day ?? $this->defaultFinePerDay();

            $issue = BookIssue::create([
                'tenant_id'      => tenant('id'),
                'book_id'        => $bookId,
                'member_id'      => $member->id,
                'issue_date'     => $issueDate,
                'due_date'       => $dueDate,
                'fine_per_day'   => $rate,
                'fine_status'    => 'none',
                'book_condition' => 'good',
                'status'         => 'issued',
                'note'           => $note,
                'created_by'     => Auth::id(),
            ]);

            // Decrement available INSIDE the transaction
            $book->decrement('available');

            return $issue;
        });
    }

    // ── Return a Book ─────────────────────────────────────────────────────────

    /**
     * Process a book return with fine calculation.
     * Handles stock adjustment correctly for all return conditions.
     */
    public function returnBook(
        BookIssue $issue,
        string    $returnDate,
        string    $condition    = 'good',
        float     $damageCharge = 0.0,
        ?string   $damageNote  = null,
        ?string   $note        = null
    ): array {
        if ($issue->status === 'returned') {
            throw new \RuntimeException('This book has already been returned.');
        }

        $due    = Carbon::parse($this->ds($issue->due_date))->startOfDay();
        $ret    = Carbon::parse($returnDate)->startOfDay();
        $late   = $ret->lessThanOrEqualTo($due) ? 0 : (int) $due->diffInDays($ret);
        $lateFine   = $late * (float) ($issue->fine_per_day ?? 0);
        $totalFine  = $lateFine + max(0.0, $damageCharge);

        DB::transaction(function () use ($issue, $returnDate, $condition, $damageCharge, $damageNote, $note, $late, $totalFine) {
            DB::table('book_issues')->where('id', $issue->id)->update([
                'return_date'    => $returnDate,
                'fine_amount'    => $totalFine,
                'fine_status'    => $totalFine > 0 ? 'unpaid' : 'none',
                'return_type'    => $late > 0 ? 'late' : 'on_time',
                'status'         => 'returned',
                'returned_by'    => Auth::id(),
                'book_condition' => $condition,
                'damage_charge'  => max(0.0, $damageCharge),
                'damage_note'    => $damageNote,
                'note'           => $note ?? $issue->note,
                'updated_at'     => now(),
            ]);

            // BUG FIX — Stock integrity:
            // At issue time: available was decremented.
            // On return:
            //   good/damaged → return copy to shelf → increment available
            //   torn/lost    → copy is gone → decrement quantity, but available stays
            //                  (available was already reduced at issue; copy is gone so we
            //                   also reduce quantity to keep quantity = on_shelf + issued)
            if (in_array($condition, ['torn', 'lost'])) {
                Book::where('id', $issue->book_id)->decrement('quantity');
                // available stays at (pre-issue-1), which is correct:
                // the book is gone, was already removed from available
            } else {
                Book::where('id', $issue->book_id)->increment('available');
            }
        });

        return [
            'late_days'    => $late,
            'late_fine'    => $lateFine,
            'damage_charge'=> $damageCharge,
            'total_fine'   => $totalFine,
            'condition'    => $condition,
        ];
    }

    // ── Renew ─────────────────────────────────────────────────────────────────

    /**
     * Renew (extend due date) for an active issue.
     *
     * @throws \RuntimeException on business rule violation
     */
    public function renewIssue(BookIssue $issue, string $newDueDate, ?string $note = null): BookIssue
    {
        if ($issue->status === 'returned') {
            throw new \RuntimeException('Returned books cannot be renewed.');
        }

        $maxRenewals = $this->maxRenewals();
        if ($maxRenewals > 0 && $issue->renewal_count >= $maxRenewals) {
            throw new \RuntimeException(
                "Maximum renewals ({$maxRenewals}) reached for this book. It must be returned first."
            );
        }

        $issue->update([
            'due_date'       => $newDueDate,
            'status'         => 'issued',   // clear overdue status
            'renewal_count'  => $issue->renewal_count + 1,
            'last_renewed_at'=> now(),
            'note'           => $note ?? $issue->note,
        ]);

        return $issue->fresh();
    }

    // ── Fine Waiver Completion ────────────────────────────────────────────────

    /**
     * Complete a fine waiver after Finance approval.
     * Called by the FinanceApprovalObserver when approval status → 'approved'.
     */
    public function completeWaiver(int $issueId, string $approvedBy): void
    {
        DB::table('book_issues')->where('id', $issueId)->update([
            'fine_status' => 'waived',
            'fine_note'   => 'Waived by Finance. Approved by: ' . $approvedBy,
            'updated_at'  => now(),
        ]);
    }

    // ── syncOverdue (tenant-scoped) ────────────────────────────────────────────

    public function syncOverdue(): void
    {
        DB::table('book_issues')
            ->where('tenant_id', tenant('id'))   // always tenant-scoped
            ->where('status', 'issued')
            ->where('due_date', '<', now()->toDateString())
            ->where('is_delete', 0)
            ->update(['status' => 'overdue', 'updated_at' => now()]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function defaultDueDate(?string $fromDate = null): string
    {
        $from = $fromDate ? Carbon::parse($fromDate) : now();
        return $from->addDays($this->defaultLoanDays())->toDateString();
    }

    public function daysLate(mixed $dueDate, mixed $returnDate): int
    {
        $due    = Carbon::parse($dueDate)->startOfDay();
        $return = Carbon::parse($returnDate)->startOfDay();
        return $return->lessThanOrEqualTo($due) ? 0 : (int) $due->diffInDays($return);
    }

    private function ds(mixed $date): string
    {
        if ($date instanceof Carbon) return $date->format('Y-m-d');
        return substr((string) $date, 0, 10);
    }
}
