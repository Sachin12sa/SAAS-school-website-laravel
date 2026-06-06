<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\Finance\BadDebtRecord;
use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\Invoice;
use Illuminate\Support\Facades\DB;

class BadDebtService
{
    public function __construct(
        private AccountingService $accounting,
        private AuditService      $audit,
    ) {}

    /**
     * Write off an invoice's balance as bad debt.
     * JE: DR Bad Debt Expense (5000) / CR Accounts Receivable (1100)
     */
    public function writeOff(int $invoiceId, float $amount, string $reason): BadDebtRecord
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if (!$invoice->isPublished()) {
            throw new \RuntimeException('Can only write off published (unpaid) invoices.');
        }
        if ($amount > (float)$invoice->balance) {
            throw new \InvalidArgumentException('Write-off amount cannot exceed the invoice balance.');
        }

        return DB::transaction(function () use ($invoice, $amount, $reason) {
            $badDebtAccountId    = ChartOfAccount::byCode('5000')->value('id')
                ?? throw new \RuntimeException('Account 5000 (Bad Debt Expense) not found.');
            $receivableAccountId = ChartOfAccount::byCode('1100')->value('id')
                ?? throw new \RuntimeException('Account 1100 (Accounts Receivable) not found.');

            $je = $this->accounting->createEntry(
                now(),
                "Bad debt write-off — Invoice {$invoice->invoice_no}: {$reason}",
                [
                    ['account_id' => $badDebtAccountId,    'debit' => $amount, 'credit' => 0,      'description' => $invoice->invoice_no],
                    ['account_id' => $receivableAccountId, 'debit' => 0,       'credit' => $amount, 'description' => $invoice->invoice_no],
                ],
                $invoice,
            );

            // Update invoice balance
            $newBalance = max(0, round((float)$invoice->balance - $amount, 2));
            $invoice->update([
                'balance' => $newBalance,
                'status'  => $newBalance <= 0 ? 'void' : $invoice->status,
            ]);

            $this->audit->log(
                AuditService::ACTION_BAD_DEBT_WRITEOFF, 'bad_debt', $invoice->id, $invoice->invoice_no,
                "Bad debt write-off — Invoice {$invoice->invoice_no} — Rs. " . number_format($amount, 2) . " — {$reason}",
                amount: $amount, studentId: $invoice->student_id,
            );

            return BadDebtRecord::create([
                'student_id'         => $invoice->student_id,
                'fee_invoice_id'     => $invoice->id,
                'written_off_amount' => $amount,
                'write_off_date'     => now()->toDateString(),
                'reason'             => $reason,
                'journal_entry_id'   => $je->id,
                'recovered_amount'   => 0,
                'status'             => 'written_off',
                'approved_by'        => auth()->id(),
                'created_by'         => auth()->id(),
            ]);
        });
    }

    /**
     * Record a recovery payment against a bad debt write-off.
     * JE: DR Cash/Bank / CR Bad Debt Expense (recovery)
     */
    public function recordRecovery(int $recordId, float $amount, string $methodKey = 'cash'): BadDebtRecord
    {
        $record = BadDebtRecord::findOrFail($recordId);

        if ($amount > $record->recoverable_amount) {
            throw new \InvalidArgumentException("Recovery amount exceeds the remaining bad debt balance.");
        }

        return DB::transaction(function () use ($record, $amount, $methodKey) {
            $cashAccountId    = $this->resolveCashAccount($methodKey);
            $badDebtAccountId = ChartOfAccount::byCode('5000')->value('id')
                ?? throw new \RuntimeException('Account 5000 not found.');

            $je = $this->accounting->createEntry(
                now(),
                "Bad debt recovery — Invoice #{$record->fee_invoice_id}",
                [
                    ['account_id' => $cashAccountId,    'debit' => $amount, 'credit' => 0],
                    ['account_id' => $badDebtAccountId, 'debit' => 0,       'credit' => $amount],
                ],
                $record->invoice,
            );

            $newRecovered = round((float)$record->recovered_amount + $amount, 2);
            $record->update([
                'recovered_amount'           => $newRecovered,
                'recovery_journal_entry_id'  => $je->id,
                'status'                     => $newRecovered >= (float)$record->written_off_amount
                    ? 'fully_recovered' : 'partially_recovered',
            ]);

            return $record->fresh();
        });
    }

    private function resolveCashAccount(string $methodKey): int
    {
        $mapping = \App\Models\Finance\PaymentMethodMapping::where('method_key', $methodKey)->first();
        if ($mapping) return $mapping->chart_account_id;

        return ChartOfAccount::byCode('1000')->value('id')
            ?? throw new \RuntimeException('Account 1000 (Cash on Hand) not found.');
    }
}
