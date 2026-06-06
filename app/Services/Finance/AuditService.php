<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * AuditService — central write-once logger for all Finance operations.
 *
 * Inject into every Finance service that mutates financial data.
 * Never throws — audit failures are swallowed and logged to Laravel log
 * so a broken audit entry never blocks a financial transaction.
 */
class AuditService
{
    // ── Standard action constants ────────────────────────────────────────────
    const ACTION_INVOICE_CREATED    = 'invoice_created';
    const ACTION_INVOICE_PUBLISHED  = 'invoice_published';
    const ACTION_INVOICE_CANCELLED  = 'invoice_cancelled';
    const ACTION_PAYMENT_COLLECTED  = 'payment_collected';
    const ACTION_PAYMENT_REFUNDED   = 'payment_refunded';
    const ACTION_CREDIT_NOTE_CREATED   = 'credit_note_created';
    const ACTION_CREDIT_NOTE_APPROVED  = 'credit_note_approved';
    const ACTION_DEBIT_NOTE_CREATED    = 'debit_note_created';
    const ACTION_DEBIT_NOTE_APPROVED   = 'debit_note_approved';
    const ACTION_ADVANCE_RECORDED      = 'advance_deposit_recorded';
    const ACTION_ADVANCE_APPLIED       = 'advance_deposit_applied';
    const ACTION_BAD_DEBT_WRITEOFF     = 'bad_debt_writeoff';
    const ACTION_BAD_DEBT_RECOVERY     = 'bad_debt_recovery';
    const ACTION_OPENING_BALANCE_SET   = 'opening_balance_set';
    const ACTION_FEE_BULK_UPDATED      = 'fee_bulk_updated';
    const ACTION_DISCOUNT_ASSIGNED     = 'discount_assigned';
    const ACTION_DISCOUNT_REVOKED      = 'discount_revoked';
    const ACTION_JOURNAL_ENTRY_CREATED = 'journal_entry_created';
    const ACTION_JOURNAL_ENTRY_REVERSED = 'journal_entry_reversed';

    /**
     * Write a single audit entry.
     *
     * @param  string      $action       One of the ACTION_* constants
     * @param  string      $entityType   e.g. 'invoice', 'payment', 'credit_note'
     * @param  int|null    $entityId     The model primary key
     * @param  string|null $refNo        Human-readable reference e.g. "INV-2026-00001"
     * @param  string      $description  Full human-readable sentence for auditors
     * @param  array|null  $oldValues    Snapshot before change
     * @param  array|null  $newValues    Snapshot after change
     * @param  float|null  $amount       Monetary amount involved
     * @param  int|null    $studentId    Student affected (if applicable)
     * @param  array|null  $metadata     Any extra context
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId,
        ?string $refNo,
        string $description,
        ?array $oldValues   = null,
        ?array $newValues   = null,
        ?float $amount      = null,
        ?int $studentId     = null,
        ?array $metadata    = null,
    ): void {
        try {
            $actor = auth()->user();
            $request = app(Request::class);

            // Resolve student name snapshot (avoids join on every audit read)
            $studentName = null;
            if ($studentId) {
                $studentName = \App\Models\User::find($studentId)?->name;
            }

            FinanceAuditLog::create([
                'actor_id'     => $actor?->id,
                'actor_name'   => $actor?->name,
                'actor_role'   => $this->resolveRole($actor),
                'action'       => $action,
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'entity_ref_no'=> $refNo,
                'description'  => $description,
                'old_values'   => $oldValues,
                'new_values'   => $newValues,
                'amount'       => $amount,
                'student_id'   => $studentId,
                'student_name' => $studentName,
                'ad_timestamp' => now(),
                'ip_address'   => $request->ip(),
                'user_agent'   => $request->userAgent(),
                'metadata'     => $metadata,
            ]);
        } catch (\Throwable $e) {
            // Never break a financial transaction over audit failure
            Log::error('[AuditService] Failed to write audit entry: ' . $e->getMessage(), [
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
            ]);
        }
    }

    /**
     * Convenience: log with minimal parameters when no monetary value is involved.
     */
    public function logSimple(string $action, string $entityType, ?int $entityId, string $description): void
    {
        $this->log($action, $entityType, $entityId, null, $description);
    }

    // ── Private Helpers ──────────────────────────────────────────────────────

    private function resolveRole(?\App\Models\User $user): ?string
    {
        if (!$user) {
            return 'system';
        }
        return match ((int) $user->user_type) {
            1 => 'admin',
            2 => 'teacher',
            3 => 'student',
            4 => 'parent',
            5 => 'accountant',
            6 => 'librarian',
            default => 'staff',
        };
    }
}
