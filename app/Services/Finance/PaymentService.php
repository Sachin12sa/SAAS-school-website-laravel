<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\FeeConfig;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\Finance\Payment;
use App\Models\Finance\PaymentAllocation;
use App\Models\Finance\PaymentMethodMapping;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        private AccountingService $accounting,
        private AuditService      $audit,
    ) {}

    /**
     * Process a payment against a published invoice.
     *
     * Creates:
     *   - A Payment record with receipt number
     *   - FIFO PaymentAllocation records across invoice lines
     *   - A balanced journal entry: DR Cash/Bank/Gateway · CR Accounts Receivable
     *   - Updates invoice paid_amount, balance, status
     *
     * @throws \RuntimeException if invoice is not payable
     * @throws \RuntimeException if idempotency key already exists (duplicate gateway payment)
     */
    public function processPayment(
        int $invoiceId,
        float $amount,
        string $methodKey,
        ?Carbon $paymentDate = null,
        ?int $bankProfileId = null,
        ?string $transactionRef = null,
        ?string $gatewayPidx = null,
        ?string $gatewayProvider = null,
        ?string $idempotencyKey = null,
        ?string $notes = null,
    ): Payment {
        $invoice = Invoice::with('lines')->findOrFail($invoiceId);

        if (!$invoice->isPayable()) {
            throw new \RuntimeException("Invoice {$invoice->invoice_no} cannot accept payments (status: {$invoice->status}).");
        }

        if ($amount <= 0) {
            throw new \InvalidArgumentException("Payment amount must be greater than zero.");
        }

        $amount = min(round($amount, 2), round((float) $invoice->balance, 2));

        // Idempotency guard — prevents duplicate gateway webhooks
        if ($idempotencyKey) {
            $existing = Payment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                Log::info("[PaymentService] Duplicate payment blocked. Key: {$idempotencyKey}");
                return $existing;
            }
        }

        return DB::transaction(function () use ($invoice, $amount, $methodKey, $paymentDate, $bankProfileId, $transactionRef, $gatewayPidx, $gatewayProvider, $idempotencyKey, $notes) {
            $paymentDate ??= now();

            // Resolve the cash/bank/gateway asset account for the DR side
            $debitAccountId = $this->resolveDebitAccount($methodKey, $bankProfileId);
            $receivableAccount = ChartOfAccount::byCode('1100')->first()
                ?? throw new \RuntimeException('Account 1100 (Accounts Receivable) not found.');

            // Build double-entry journal
            $je = $this->accounting->createEntry(
                $paymentDate,
                "Payment received — Invoice {$invoice->invoice_no}",
                [
                    ['account_id' => $debitAccountId,          'debit' => $amount, 'credit' => 0,      'description' => $invoice->invoice_no],
                    ['account_id' => $receivableAccount->id,   'debit' => 0,       'credit' => $amount, 'description' => $invoice->invoice_no],
                ],
                $invoice,
                $invoice->academic_session_id,
            );

            // Create payment record
            $payment = Payment::create([
                'receipt_no'            => $this->generateReceiptNo(),
                'fee_invoice_id'        => $invoice->id,
                'student_id'            => $invoice->student_id,
                'amount'                => $amount,
                'payment_method_key'    => $methodKey,
                'bank_profile_id'       => $bankProfileId,
                'transaction_reference' => $transactionRef,
                'gateway_pidx'          => $gatewayPidx,
                'gateway_provider'      => $gatewayProvider,
                'journal_entry_id'      => $je->id,
                'idempotency_key'       => $idempotencyKey,
                'notes'                 => $notes,
                'collected_by'          => auth()->id(),
                'payment_date'          => $paymentDate,
            ]);

            // FIFO allocation across invoice lines
            $this->allocateFifo($payment, $invoice, $amount);

            // Update invoice totals and status
            $newPaid    = round((float) $invoice->paid_amount + $amount, 2);
            $newBalance = max(0, round((float) $invoice->net_amount - $newPaid, 2));
            $newStatus  = $newBalance <= 0 ? 'paid' : 'partial';

            $invoice->update([
                'paid_amount' => $newPaid,
                'balance'     => $newBalance,
                'status'      => $newStatus,
            ]);

            $this->audit->log(
                AuditService::ACTION_PAYMENT_COLLECTED,
                'payment', $payment->id, $payment->receipt_no,
                "Payment Rs. " . number_format($amount, 2) . " collected via {$methodKey} — Invoice {$invoice->invoice_no} — Receipt {$payment->receipt_no}",
                newValues: ['method' => $methodKey, 'status' => $newStatus],
                amount: $amount, studentId: $invoice->student_id,
            );

            return $payment;
        });
    }

    /**
     * Process a gateway (Khalti/eSewa) payment via pidx lookup.
     * Used by webhook controllers — idempotent by pidx.
     */
    public function processGatewayPayment(
        string $pidx,
        string $provider,
        float $amountNpr,
    ): ?Payment {
        // Find the invoice associated with this gateway payment initiation
        // Gateway invoices store the pidx at initiation time in a gateway_pidx column
        $existing = Payment::where('gateway_pidx', $pidx)->first();
        if ($existing) {
            Log::info("[PaymentService] Gateway payment already processed. pidx={$pidx}");
            return $existing;
        }

        // Look up invoice by pidx stored at initiation
        $invoice = Invoice::where('notes', 'like', "%pidx:{$pidx}%")
            ->orWhereHas('student', fn ($q) => $q->where('id', '>', 0)) // placeholder
            ->first();

        // The actual lookup is done via the gateway_pidx stored on the invoice itself
        // This is handled by the webhook controller which passes the invoice_id directly
        return null;
    }

    /**
     * Process payment directly by invoice ID (for gateway callbacks with known invoice).
     */
    public function processGatewayPaymentForInvoice(
        int $invoiceId,
        float $amount,
        string $provider,
        string $pidx,
    ): Payment {
        return $this->processPayment(
            invoiceId:       $invoiceId,
            amount:          $amount,
            methodKey:       $provider,
            transactionRef:  $pidx,
            gatewayPidx:     $pidx,
            gatewayProvider: $provider,
            idempotencyKey:  $pidx,
            notes:           "Gateway payment via {$provider}",
        );
    }

    /**
     * Generate the printable receipt data array for a payment.
     */
    public function generateReceipt(int $paymentId): array
    {
        $payment = Payment::with([
            'invoice.lines.feeType',
            'invoice.student',
            'invoice.academicSession',
            'allocations.invoiceLine.feeType',
            'collector',
            'bankProfile',
        ])->findOrFail($paymentId);

        return [
            'payment'      => $payment,
            'invoice'      => $payment->invoice,
            'student'      => $payment->invoice->student,
            'allocations'  => $payment->allocations,
            'school_name'  => \App\Models\SiteSetting::get('school_name', 'Shikshara School'),
            'school_logo'  => \App\Models\SiteSetting::get('school_logo'),
            'school_address' => \App\Models\SiteSetting::get('school_address'),
            'printed_at'   => now(),
        ];
    }

    // ── Private Helpers ──────────────────────────────────────────────────────

    /**
     * FIFO allocation: apply payment amount across invoice lines oldest-first.
     */
    private function allocateFifo(Payment $payment, Invoice $invoice, float $remaining): void
    {
        foreach ($invoice->lines()->orderBy('sort_order')->get() as $line) {
            if ($remaining <= 0) {
                break;
            }

            $outstanding = max(0, (float) $line->net_amount - $line->allocated_amount);
            if ($outstanding <= 0) {
                continue;
            }

            $allocate = min($remaining, $outstanding);

            PaymentAllocation::create([
                'fee_payment_id'     => $payment->id,
                'fee_invoice_line_id' => $line->id,
                'allocated_amount'   => round($allocate, 2),
            ]);

            $remaining = round($remaining - $allocate, 2);
        }
    }

    /**
     * Resolve the debit-side ledger account for a payment method.
     * Falls back to Cash on Hand (1000) if no mapping exists.
     */
    private function resolveDebitAccount(string $methodKey, ?int $bankProfileId): int
    {
        // 1. A specific bank profile wins — the fee lands in THAT real account.
        //    Resolve through its linked office account (one source of truth),
        //    falling back to the profile's own GL account.
        if ($bankProfileId) {
            $profile = \App\Models\Finance\BankProfile::with('officeAccount')->find($bankProfileId);
            $resolved = $profile?->resolveChartAccountId();
            if ($resolved) {
                return $resolved;
            }
        }

        // 2. Otherwise route by payment method mapping (cash/khalti/esewa → GL).
        $mapping = PaymentMethodMapping::where('method_key', $methodKey)
            ->where('is_active', true)
            ->with('chartAccount')
            ->first();

        if ($mapping) {
            return $mapping->chart_account_id;
        }

        // 3. Final fallback: Cash on Hand.
        $cashAccount = ChartOfAccount::byCode('1000')->value('id');
        return $cashAccount ?? throw new \RuntimeException('Account 1000 (Cash on Hand) not found. Run the seeder.');
    }

    private function generateReceiptNo(): string
    {
        $prefix = FeeConfig::get('receipt_prefix', 'RCPT');
        $year   = now()->format('Y');
        $latest = Payment::withoutGlobalScope('tenant')
            ->where('receipt_no', 'like', "{$prefix}-{$year}-%")
            ->max('receipt_no');

        $next = $latest
            ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1
            : 1;

        return "{$prefix}-{$year}-" . str_pad($next, 6, '0', STR_PAD_LEFT);
    }
}
