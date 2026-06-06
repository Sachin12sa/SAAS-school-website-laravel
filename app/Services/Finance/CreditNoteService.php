<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\CreditNote;
use App\Models\Finance\FeeConfig;
use App\Models\Finance\Invoice;
use Illuminate\Support\Facades\DB;

class CreditNoteService
{
    public function __construct(
        private AccountingService $accounting,
        private AuditService      $audit,
    ) {}

    /**
     * Create a Credit Note (revenue reduction).
     * Once approved, creates JE: DR Fee Revenue / CR Accounts Receivable
     * and reduces the invoice balance.
     */
    public function create(
        int $invoiceId,
        float $amount,
        string $reason,
        string $type = 'correction',
        ?int $invoiceLineId = null,
        ?string $notes = null,
    ): CreditNote {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isDraft()) {
            throw new \RuntimeException('Cannot create a credit note on a draft invoice. Publish it first.');
        }

        if ($amount > (float)$invoice->net_amount) {
            throw new \InvalidArgumentException('Credit note amount cannot exceed the invoice total.');
        }

        $prefix = FeeConfig::get('credit_note_prefix', 'CN');
        $year   = now()->format('Y');
        $latest = CreditNote::withoutGlobalScope('tenant')
            ->where('credit_note_no', 'like', "{$prefix}-{$year}-%")
            ->max('credit_note_no');
        $next = $latest ? ((int)substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
        $creditNoteNo = "{$prefix}-{$year}-" . str_pad($next, 5, '0', STR_PAD_LEFT);

        return CreditNote::create([
            'credit_note_no'      => $creditNoteNo,
            'student_id'          => $invoice->student_id,
            'fee_invoice_id'      => $invoice->id,
            'fee_invoice_line_id' => $invoiceLineId,
            'amount'              => $amount,
            'reason'              => $reason,
            'type'                => $type,
            'status'              => 'draft',
            'notes'               => $notes,
            'created_by'          => auth()->id(),
        ]);
    }

    /**
     * Approve and apply a credit note.
     * JE: DR Fee Revenue (4000) / CR Accounts Receivable (1100)
     * Reduces invoice balance.
     */
    public function approve(int $creditNoteId): CreditNote
    {
        $cn = CreditNote::findOrFail($creditNoteId);

        if (!$cn->isDraft()) {
            throw new \RuntimeException("Credit note {$cn->credit_note_no} is already {$cn->status}.");
        }

        return DB::transaction(function () use ($cn) {
            $revenueAccountId    = ChartOfAccount::byCode('4000')->value('id')
                ?? throw new \RuntimeException('Account 4000 (Fee Revenue) not found.');
            $receivableAccountId = ChartOfAccount::byCode('1100')->value('id')
                ?? throw new \RuntimeException('Account 1100 (Accounts Receivable) not found.');

            $je = $this->accounting->createEntry(
                now(),
                "Credit Note {$cn->credit_note_no}: {$cn->reason}",
                [
                    ['account_id' => $revenueAccountId,    'debit' => (float)$cn->amount, 'credit' => 0],
                    ['account_id' => $receivableAccountId, 'debit' => 0,                   'credit' => (float)$cn->amount],
                ],
                $cn->invoice,
            );

            $cn->update([
                'status'       => 'applied',
                'approved_by'  => auth()->id(),
                'approved_at'  => now(),
                'journal_entry_id' => $je->id,
            ]);

            // Reduce invoice balance
            $invoice    = $cn->invoice;
            $newBalance = max(0, round((float)$invoice->balance - (float)$cn->amount, 2));
            $invoice->update(['balance' => $newBalance]);

            $this->audit->log(
                AuditService::ACTION_CREDIT_NOTE_APPROVED,
                'credit_note', $cn->id, $cn->credit_note_no,
                "Credit note {$cn->credit_note_no} approved — Rs. " . number_format((float)$cn->amount, 2) . " — {$cn->reason}",
                amount: (float)$cn->amount, studentId: $cn->student_id,
            );

            return $cn->fresh();
        });
    }

    public function reject(int $creditNoteId): CreditNote
    {
        $cn = CreditNote::findOrFail($creditNoteId);
        if (!$cn->isDraft()) {
            throw new \RuntimeException("Credit note is already {$cn->status}.");
        }
        $cn->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        return $cn;
    }
}
