<?php

namespace App\Services\Finance;

use App\Services\Finance\AuditService;

use App\Models\AcademicSessionModel;
use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\FeeConfig;
use App\Models\Finance\FiscalYear;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\FeeType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private AccountingService      $accounting,
        private DiscountService        $discounts,
        private FeeStructureService    $structure,
        private AuditService           $audit,
        private ?AdvanceDepositService $advanceDeposits = null,
    ) {
        // AdvanceDepositService is optional to avoid circular deps during seeding
    }

    /**
     * Create a blank draft invoice for a student.
     */
    public function createDraft(int $studentId, ?int $sessionId = null, ?int $periodId = null): Invoice
    {
        $student = User::findOrFail($studentId);
        $session = $sessionId
            ? AcademicSessionModel::findOrFail($sessionId)
            : AcademicSessionModel::getCurrent();
        $fiscalYear = FiscalYear::current()->first();

        return Invoice::create([
            'invoice_no'          => $this->generateInvoiceNo(),
            'student_id'          => $studentId,
            'class_id'            => $student->class_id,
            'academic_session_id' => $session?->id,
            'fiscal_year_id'      => $fiscalYear?->id,
            'payment_period_id'   => $periodId,
            'status'              => 'draft',
            'subtotal'            => 0,
            'discount_total'      => 0,
            'net_amount'          => 0,
            'paid_amount'         => 0,
            'balance'             => 0,
            'created_by'          => auth()->id(),
        ]);
    }

    /**
     * Add a regular fee-type line to a draft invoice.
     * Automatically looks up the class-based price from the structure matrix,
     * then applies the student's active discounts (only if the fee is discountable).
     */
    public function addLine(int $invoiceId, int $feeTypeId, ?float $amount = null, ?int $periodId = null): InvoiceLine
    {
        $invoice = $this->guardDraft($invoiceId);
        $feeType = FeeType::findOrFail($feeTypeId);
        $student = User::findOrFail($invoice->student_id);

        // Resolve amount: explicit → matrix → fee type default
        if ($amount === null) {
            $amount = $this->structure->getAmountForStudent(
                $feeTypeId,
                $student->class_id,
                $student->section_id,
                $invoice->academic_session_id,
                $periodId,
            );
        }

        $discountAmount = 0;
        if ($feeType->is_discountable) {
            $result = $this->discounts->calculateEffectiveDiscount($invoice->student_id, $feeTypeId, $amount);
            $discountAmount = $result['total_discount'];
        }

        return DB::transaction(function () use ($invoice, $feeType, $amount, $discountAmount, $periodId) {
            $nextSort = ($invoice->lines()->max('sort_order') ?? 0) + 1;

            $line = InvoiceLine::create([
                'fee_invoice_id'  => $invoice->id,
                'fee_type_id'     => $feeType->id,
                'description'     => $feeType->name,
                'quantity'        => 1,
                'unit_amount'     => $amount,
                'discount_amount' => $discountAmount,
                'net_amount'      => max(0, round($amount - $discountAmount, 2)),
                'sort_order'      => $nextSort,
                'line_type'       => 'regular',
                'payment_period_id' => $periodId,
            ]);

            $invoice->recalculate();
            return $line;
        });
    }

    /**
     * Add an ad-hoc additional fee line (uses an existing fee type but outside the normal structure).
     */
    public function addAdditionalFee(int $invoiceId, int $feeTypeId, float $amount, string $description = ''): InvoiceLine
    {
        $invoice = $this->guardDraft($invoiceId);
        $feeType = FeeType::findOrFail($feeTypeId);

        return DB::transaction(function () use ($invoice, $feeType, $amount, $description) {
            $line = InvoiceLine::create([
                'fee_invoice_id'  => $invoice->id,
                'fee_type_id'     => $feeType->id,
                'description'     => $description ?: ('Additional: ' . $feeType->name),
                'quantity'        => 1,
                'unit_amount'     => $amount,
                'discount_amount' => 0,
                'net_amount'      => $amount,
                'sort_order'      => ($invoice->lines()->max('sort_order') ?? 0) + 1,
                'line_type'       => 'additional',
            ]);

            $invoice->recalculate();
            return $line;
        });
    }

    /**
     * Add a one-off custom line with a free-text description (e.g. "Library fine – broken book").
     */
    public function addCustomLine(int $invoiceId, string $description, float $amount): InvoiceLine
    {
        $invoice = $this->guardDraft($invoiceId);

        return DB::transaction(function () use ($invoice, $description, $amount) {
            $line = InvoiceLine::create([
                'fee_invoice_id' => $invoice->id,
                'fee_type_id'    => null,
                'description'    => $description,
                'quantity'       => 1,
                'unit_amount'    => $amount,
                'discount_amount'=> 0,
                'net_amount'     => $amount,
                'sort_order'     => ($invoice->lines()->max('sort_order') ?? 0) + 1,
                'line_type'      => 'custom',
            ]);

            $invoice->recalculate();
            return $line;
        });
    }

    /**
     * Remove a line from a draft invoice.
     */
    public function removeLine(int $lineId): void
    {
        $line    = InvoiceLine::findOrFail($lineId);
        $invoice = $this->guardDraft($line->fee_invoice_id);

        DB::transaction(function () use ($line, $invoice) {
            $line->delete();
            $invoice->recalculate();
        });
    }

    /**
     * Publish a draft invoice → creates double-entry journal:
     *   DR  Accounts Receivable (1100)
     *   CR  Fee Revenue (4000) [per line, using fee type's chart account if set]
     */
    public function publish(int $invoiceId): Invoice
    {
        $invoice = Invoice::with('lines.feeType')->findOrFail($invoiceId);

        if (!$invoice->isDraft()) {
            throw new \RuntimeException("Invoice {$invoice->invoice_no} is not in draft status.");
        }

        if ($invoice->lines->isEmpty()) {
            throw new \RuntimeException("Cannot publish an invoice with no line items.");
        }

        return DB::transaction(function () use ($invoice) {
            $receivableAccount = ChartOfAccount::byCode('1100')->first()
                ?? throw new \RuntimeException('Account 1100 (Accounts Receivable) not found. Run: php artisan finance:seed-defaults');

            $revenueAccountId = ChartOfAccount::byCode('4000')->value('id')
                ?? throw new \RuntimeException('Account 4000 (Fee Revenue) not found. Run: php artisan finance:seed-defaults');

            $netAmount = (float) $invoice->net_amount;

            // Clean balanced double-entry:
            //   DR Accounts Receivable   net_amount
            //   CR Fee Revenue           net_amount
            // Discounts are already embedded in net_amount — no separate JE line needed.
            $je = $this->accounting->createEntry(
                now(),
                "Invoice published: {$invoice->invoice_no}",
                [
                    [
                        'account_id'  => $receivableAccount->id,
                        'debit'       => $netAmount,
                        'credit'      => 0,
                        'description' => $invoice->invoice_no,
                    ],
                    [
                        'account_id'  => $revenueAccountId,
                        'debit'       => 0,
                        'credit'      => $netAmount,
                        'description' => $invoice->invoice_no,
                    ],
                ],
                $invoice,
                $invoice->academic_session_id,
            );

            $invoice->update([
                'status'           => 'published',
                'published_at'     => now(),
                'is_locked'        => FeeConfig::getBool('lock_paid_invoices', true),
                'journal_entry_id' => $je->id,
            ]);

            // Auto-apply any advance deposits this student has on file
            if ($this->advanceDeposits) {
                $this->advanceDeposits->autoApplyOnPublish($invoice->id);
            }

            $fresh = $invoice->fresh();

            $this->audit->log(
                AuditService::ACTION_INVOICE_PUBLISHED,
                'invoice', $fresh->id, $fresh->invoice_no,
                "Invoice {$fresh->invoice_no} published — Rs. " . number_format((float)$fresh->net_amount, 2) . " — Student: {$invoice->student->name}",
                newValues: ['status' => 'published', 'net_amount' => (float)$fresh->net_amount],
                amount: (float)$fresh->net_amount,
                studentId: $fresh->student_id,
            );

            return $fresh;
        });
    }

    /**
     * Cancel a published invoice → creates reversing journal entry.
     */
    public function cancel(int $invoiceId, string $reason): Invoice
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isCancelled()) {
            throw new \RuntimeException("Invoice {$invoice->invoice_no} is already cancelled.");
        }

        if ($invoice->isPaid() || $invoice->isPartial()) {
            throw new \RuntimeException("Cannot cancel an invoice that has payments. Issue a credit note instead.");
        }

        return DB::transaction(function () use ($invoice, $reason) {
            if ($invoice->journal_entry_id) {
                $this->accounting->reverseEntry($invoice->journal_entry_id, "Cancellation: {$reason}");
            }

            $invoice->update([
                'status'               => 'cancelled',
                'cancelled_at'         => now(),
                'cancellation_reason'  => $reason,
                'is_locked'            => true,
            ]);

            return $invoice->fresh();
        });
    }

    /**
     * Get a student's complete billing workspace: all invoices + unpaid balances.
     */
    public function getStudentBillingSheet(int $studentId): array
    {
        $student  = User::with('myClass')->findOrFail($studentId);
        $session  = AcademicSessionModel::getCurrent();

        $invoices = Invoice::forStudent($studentId)
            ->with(['lines.feeType', 'payments', 'paymentPeriod'])
            ->orderByDesc('created_at')
            ->get();

        $totalBilled      = $invoices->filter(fn ($i) => $i->isPublished())->sum('net_amount');
        $totalPaid        = $invoices->filter(fn ($i) => $i->isPublished())->sum('paid_amount');
        $totalOutstanding = $invoices->filter(fn ($i) => !$i->isPaid() && !$i->isCancelled() && $i->isPublished())->sum('balance');
        $overdueCount     = $invoices->filter(fn ($i) => $i->is_overdue)->count();

        return compact('student', 'session', 'invoices', 'totalBilled', 'totalPaid', 'totalOutstanding', 'overdueCount');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function guardDraft(int $invoiceId): Invoice
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if (!$invoice->isDraft()) {
            throw new \RuntimeException("Invoice {$invoice->invoice_no} is already {$invoice->status}. Only draft invoices can be modified.");
        }

        return $invoice;
    }

    private function generateInvoiceNo(): string
    {
        $prefix = FeeConfig::get('invoice_prefix', 'INV');
        $year   = now()->format('Y');
        $latest = Invoice::withoutGlobalScope('tenant')
            ->where('invoice_no', 'like', "{$prefix}-{$year}-%")
            ->max('invoice_no');

        $next = $latest
            ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1
            : 1;

        return "{$prefix}-{$year}-" . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
