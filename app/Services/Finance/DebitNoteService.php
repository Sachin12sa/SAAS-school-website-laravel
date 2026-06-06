<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\DebitNote;
use App\Models\Finance\FeeConfig;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use Illuminate\Support\Facades\DB;

class DebitNoteService
{
    public function __construct(
        private AccountingService $accounting,
        private AuditService      $audit,
    ) {}

    /**
     * Create a Debit Note (additional charge on a finalized invoice).
     * Adds a new line to the invoice when approved.
     * JE: DR Accounts Receivable / CR Fee Revenue
     */
    public function create(
        int $invoiceId,
        float $amount,
        string $description,
        string $reason,
        ?int $feeTypeId = null,
    ): DebitNote {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isDraft()) {
            throw new \RuntimeException('Cannot create a debit note on a draft invoice.');
        }
        if ($invoice->isCancelled()) {
            throw new \RuntimeException('Cannot create a debit note on a cancelled invoice.');
        }

        $prefix = FeeConfig::get('debit_note_prefix', 'DN');
        $year   = now()->format('Y');
        $latest = DebitNote::withoutGlobalScope('tenant')
            ->where('debit_note_no', 'like', "{$prefix}-{$year}-%")
            ->max('debit_note_no');
        $next = $latest ? ((int)substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
        $debitNoteNo = "{$prefix}-{$year}-" . str_pad($next, 5, '0', STR_PAD_LEFT);

        return DebitNote::create([
            'debit_note_no' => $debitNoteNo,
            'student_id'    => $invoice->student_id,
            'fee_invoice_id'=> $invoice->id,
            'amount'        => $amount,
            'fee_type_id'   => $feeTypeId,
            'description'   => $description,
            'reason'        => $reason,
            'status'        => 'draft',
            'created_by'    => auth()->id(),
        ]);
    }

    /**
     * Approve and apply a debit note.
     * JE: DR Accounts Receivable / CR Fee Revenue
     * Adds a new line to the invoice, increases balance.
     */
    public function approve(int $debitNoteId): DebitNote
    {
        $dn = DebitNote::findOrFail($debitNoteId);

        if (!$dn->isDraft()) {
            throw new \RuntimeException("Debit note {$dn->debit_note_no} is already {$dn->status}.");
        }

        return DB::transaction(function () use ($dn) {
            $receivableAccountId = ChartOfAccount::byCode('1100')->value('id')
                ?? throw new \RuntimeException('Account 1100 not found.');
            $revenueAccountId = $dn->feeType?->chart_account_id
                ?? ChartOfAccount::byCode('4000')->value('id')
                ?? throw new \RuntimeException('Account 4000 not found.');

            $je = $this->accounting->createEntry(
                now(),
                "Debit Note {$dn->debit_note_no}: {$dn->description}",
                [
                    ['account_id' => $receivableAccountId, 'debit' => (float)$dn->amount, 'credit' => 0],
                    ['account_id' => $revenueAccountId,    'debit' => 0,                   'credit' => (float)$dn->amount],
                ],
                $dn->invoice,
            );

            // Add a new line to the invoice
            $invoice = $dn->invoice;
            InvoiceLine::create([
                'fee_invoice_id'  => $invoice->id,
                'fee_type_id'     => $dn->fee_type_id,
                'description'     => $dn->description . " (DN: {$dn->debit_note_no})",
                'quantity'        => 1,
                'unit_amount'     => (float)$dn->amount,
                'discount_amount' => 0,
                'net_amount'      => (float)$dn->amount,
                'sort_order'      => 100,
                'line_type'       => 'additional',
            ]);

            // Update invoice totals
            $invoice->update([
                'net_amount' => round((float)$invoice->net_amount + (float)$dn->amount, 2),
                'subtotal'   => round((float)$invoice->subtotal   + (float)$dn->amount, 2),
                'balance'    => round((float)$invoice->balance    + (float)$dn->amount, 2),
            ]);

            $dn->update([
                'status'           => 'applied',
                'approved_by'      => auth()->id(),
                'approved_at'      => now(),
                'journal_entry_id' => $je->id,
            ]);

            $this->audit->log(
                AuditService::ACTION_DEBIT_NOTE_APPROVED,
                'debit_note', $dn->id, $dn->debit_note_no,
                "Debit note {$dn->debit_note_no} approved — Rs. " . number_format((float)$dn->amount, 2) . " — {$dn->description}",
                amount: (float)$dn->amount, studentId: $dn->student_id,
            );

            return $dn->fresh();
        });
    }
}
