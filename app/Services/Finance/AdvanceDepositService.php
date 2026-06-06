<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\Finance\AdvanceDeposit;
use App\Models\Finance\AdvanceDepositApplication;
use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\FeeConfig;
use App\Models\Finance\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdvanceDepositService
{
    public function __construct(
        private AccountingService $accounting,
        private AuditService      $audit,
    ) {}

    /**
     * Record a new advance deposit from a student/parent.
     * JE: DR Cash / CR Unapplied Advance Deposits (2000)
     */
    public function record(
        int $studentId,
        float $amount,
        string $methodKey = 'cash',
        ?Carbon $paymentDate = null,
        ?int $bankProfileId = null,
        ?string $referenceNo = null,
        ?string $notes = null,
    ): AdvanceDeposit {
        $cashAccountId = $this->resolveDebitAccount($methodKey, $bankProfileId);
        $liabilityAccountId = ChartOfAccount::byCode('2000')->value('id')
            ?? throw new \RuntimeException('Account 2000 (Unapplied Advance Deposits) not found.');

        return DB::transaction(function () use ($studentId, $amount, $methodKey, $paymentDate, $bankProfileId, $referenceNo, $notes, $cashAccountId, $liabilityAccountId) {
            $paymentDate ??= now();

            $je = $this->accounting->createEntry(
                $paymentDate,
                "Advance deposit received — Student #{$studentId}",
                [
                    ['account_id' => $cashAccountId,       'debit' => $amount, 'credit' => 0],
                    ['account_id' => $liabilityAccountId,  'debit' => 0,       'credit' => $amount],
                ],
            );

            $deposit = AdvanceDeposit::create([
                'student_id'         => $studentId,
                'deposit_amount'     => $amount,
                'applied_amount'     => 0,
                'remaining_amount'   => $amount,
                'payment_method_key' => $methodKey,
                'bank_profile_id'    => $bankProfileId,
                'reference_no'       => $referenceNo,
                'status'             => 'held',
                'journal_entry_id'   => $je->id,
                'notes'              => $notes,
                'created_by'         => auth()->id(),
                'payment_date'       => $paymentDate,
            ]);

            $this->audit->log(
                AuditService::ACTION_ADVANCE_RECORDED,
                'advance_deposit', $deposit->id, $referenceNo,
                "Advance deposit Rs. " . number_format($amount, 2) . " recorded via {$methodKey} — Student #{$studentId}",
                amount: $amount, studentId: $studentId,
            );

            return $deposit;
        });
    }

    /**
     * Auto-apply a student's advance deposits against a newly published invoice.
     * Called by InvoiceService::publish().
     * JE: DR Unapplied Advance Deposits / CR Accounts Receivable
     */
    public function autoApplyOnPublish(int $invoiceId): float
    {
        if (!FeeConfig::getBool('auto_apply_advance_deposits', true)) {
            return 0;
        }

        $invoice = Invoice::findOrFail($invoiceId);
        if ((float)$invoice->balance <= 0) {
            return 0;
        }

        $deposits = AdvanceDeposit::forStudent($invoice->student_id)
            ->withBalance()
            ->orderBy('payment_date')
            ->get();

        if ($deposits->isEmpty()) {
            return 0;
        }

        $totalApplied = 0;

        DB::transaction(function () use ($invoice, $deposits, &$totalApplied) {
            $liabilityAccountId = ChartOfAccount::byCode('2000')->value('id');
            $receivableAccountId = ChartOfAccount::byCode('1100')->value('id');

            foreach ($deposits as $deposit) {
                $remaining = (float)$invoice->fresh()->balance;
                if ($remaining <= 0) break;

                $canApply = min((float)$deposit->remaining_amount, $remaining);
                if ($canApply <= 0) continue;

                $je = $this->accounting->createEntry(
                    now(),
                    "Advance deposit applied to Invoice {$invoice->invoice_no}",
                    [
                        ['account_id' => $liabilityAccountId,  'debit' => $canApply, 'credit' => 0],
                        ['account_id' => $receivableAccountId, 'debit' => 0,          'credit' => $canApply],
                    ],
                    $invoice,
                );

                AdvanceDepositApplication::create([
                    'advance_deposit_id' => $deposit->id,
                    'fee_invoice_id'     => $invoice->id,
                    'applied_amount'     => $canApply,
                    'journal_entry_id'   => $je->id,
                    'applied_at'         => now(),
                ]);

                $newApplied   = round((float)$deposit->applied_amount + $canApply, 2);
                $newRemaining = round((float)$deposit->deposit_amount - $newApplied, 2);
                $newStatus    = $newRemaining <= 0 ? 'fully_applied' : 'partially_applied';

                $deposit->update([
                    'applied_amount'   => $newApplied,
                    'remaining_amount' => $newRemaining,
                    'status'           => $newStatus,
                ]);

                $newPaid    = round((float)$invoice->paid_amount + $canApply, 2);
                $newBalance = max(0, round((float)$invoice->net_amount - $newPaid, 2));
                $invoice->update([
                    'paid_amount' => $newPaid,
                    'balance'     => $newBalance,
                    'status'      => $newBalance <= 0 ? 'paid' : 'partial',
                ]);
                $invoice->refresh();

                $totalApplied += $canApply;
            }
        });

        return $totalApplied;
    }

    /**
     * Manually apply a specific deposit to a specific invoice.
     */
    public function applyToInvoice(int $depositId, int $invoiceId, float $amount): AdvanceDepositApplication
    {
        $deposit = AdvanceDeposit::findOrFail($depositId);
        $invoice = Invoice::findOrFail($invoiceId);

        if ($amount > (float)$deposit->remaining_amount) {
            throw new \InvalidArgumentException("Amount exceeds available deposit balance.");
        }
        if ($amount > (float)$invoice->balance) {
            throw new \InvalidArgumentException("Amount exceeds invoice balance due.");
        }

        return DB::transaction(function () use ($deposit, $invoice, $amount) {
            $liabilityAccountId  = ChartOfAccount::byCode('2000')->value('id');
            $receivableAccountId = ChartOfAccount::byCode('1100')->value('id');

            $je = $this->accounting->createEntry(
                now(),
                "Manual deposit application to Invoice {$invoice->invoice_no}",
                [
                    ['account_id' => $liabilityAccountId,  'debit' => $amount, 'credit' => 0],
                    ['account_id' => $receivableAccountId, 'debit' => 0,        'credit' => $amount],
                ],
                $invoice,
            );

            $application = AdvanceDepositApplication::create([
                'advance_deposit_id' => $deposit->id,
                'fee_invoice_id'     => $invoice->id,
                'applied_amount'     => $amount,
                'journal_entry_id'   => $je->id,
                'applied_at'         => now(),
            ]);

            $newApplied   = round((float)$deposit->applied_amount + $amount, 2);
            $newRemaining = round((float)$deposit->deposit_amount - $newApplied, 2);
            $deposit->update([
                'applied_amount'   => $newApplied,
                'remaining_amount' => $newRemaining,
                'status'           => $newRemaining <= 0 ? 'fully_applied' : 'partially_applied',
            ]);

            $newPaid    = round((float)$invoice->paid_amount + $amount, 2);
            $newBalance = max(0, round((float)$invoice->net_amount - $newPaid, 2));
            $invoice->update([
                'paid_amount' => $newPaid,
                'balance'     => $newBalance,
                'status'      => $newBalance <= 0 ? 'paid' : 'partial',
            ]);

            return $application;
        });
    }

    /** Get the total available advance balance for a student. */
    public function getStudentBalance(int $studentId): float
    {
        return (float)AdvanceDeposit::forStudent($studentId)
            ->withBalance()
            ->sum('remaining_amount');
    }

    private function resolveDebitAccount(string $methodKey, ?int $bankProfileId): int
    {
        $mapping = \App\Models\Finance\PaymentMethodMapping::where('method_key', $methodKey)->first();
        if ($mapping) return $mapping->chart_account_id;

        if ($bankProfileId) {
            $id = \App\Models\Finance\BankProfile::find($bankProfileId)?->chart_account_id;
            if ($id) return $id;
        }

        return ChartOfAccount::byCode('1000')->value('id')
            ?? throw new \RuntimeException('Account 1000 (Cash on Hand) not found.');
    }
}
