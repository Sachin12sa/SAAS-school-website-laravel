<?php

namespace App\Services;

use App\Models\ClassModel;
use App\Models\FeeGroup;
use App\Models\FeeGroupItem;
use App\Models\FeePayment;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\FeeType;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeeService
{
    // ══════════════════════════════════════════════════════════════════
    // FEE TYPE
    // ══════════════════════════════════════════════════════════════════

    public function createFeeType(array $data): FeeType
    {
        return FeeType::create([
            'name'        => $data['name'],
            'amount'      => $data['amount'],
            'frequency'   => $data['frequency'],
            'description' => $data['description'] ?? null,
            'status'      => $data['status'] ?? 1,
            'created_by'  => Auth::id(),
        ]);
    }

    /**
     * Update a fee type — simple, no cascading.
     * Fee types are templates. Amount changes in fee groups/students
     * are handled separately via the fee group propagate feature.
     */
    public function updateFeeType(FeeType $ft, array $data): FeeType
    {
        $ft->update([
            'name'             => $data['name'],
            'amount'           => $data['amount'],
            'late_fee_per_day' => $data['late_fee_per_day'] ?? $ft->late_fee_per_day,
            'frequency'        => $data['frequency'],
            'fee_category'     => $data['fee_category'] ?? $ft->fee_category,
            'description'      => $data['description'] ?? null,
            'status'           => $data['status'] ?? 1,
        ]);

        return $ft;
    }

    public function deleteFeeType(FeeType $ft): void
    {
        $ft->update(['is_delete' => 1, 'status' => 0]);
    }

    // ══════════════════════════════════════════════════════════════════
    // FEE GROUP
    // ══════════════════════════════════════════════════════════════════

    public function createFeeGroup(array $data): FeeGroup
    {
        return DB::transaction(function () use ($data) {
            $group = FeeGroup::create([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'] ?? 1,
                'created_by'  => Auth::id(),
            ]);
            $this->syncGroupItems($group, $data['items'] ?? []);
            return $group;
        });
    }

    public function updateFeeGroup(FeeGroup $group, array $data): array
    {
        $propagatedCount = 0;

        DB::transaction(function () use ($group, $data, &$propagatedCount) {
            $group->update([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'] ?? 1,
            ]);
            $group->items()->delete();
            $this->syncGroupItems($group, $data['items'] ?? []);
            // Note: propagation happens in propagateGroupUpdate() below
        });

        return ['group' => $group->fresh(), 'propagated' => 0];
    }

    /**
     * Propagate fee group changes to all pending student fees.
     *
     * @param  FeeGroup  $group
     * @param  array     $classIds   Class IDs to limit propagation (admin selects these)
     * @return int       Number of student_fee rows updated
     */
    public function propagateGroupUpdate(FeeGroup $group, array $classIds = []): int
    {
        $group->loadMissing('itemsWithType');
        $updated = 0;

        DB::transaction(function () use ($group, $classIds, &$updated) {
            foreach ($group->itemsWithType as $item) {
                $query = StudentFee::where('fee_type_id', $item->fee_type_id)
                    ->where('status', 'pending')
                    ->where('paid_amount', 0)
                    ->where('is_delete', 0);

                if (!empty($classIds)) {
                    // Admin selected specific class(es) — most reliable approach
                    $query->whereIn('class_id', $classIds);
                } else {
                    // No class filter: match by fee_group_id OR (NULL group + any class)
                    // This handles both old data (fee_group_id=NULL) and new data
                    $linkedClassIds = StudentFee::where('fee_group_id', $group->id)
                        ->distinct()->pluck('class_id')->filter();

                    if ($linkedClassIds->isNotEmpty()) {
                        $query->where(function ($q) use ($group, $linkedClassIds) {
                            $q->where('fee_group_id', $group->id)
                              ->orWhere(function ($q2) use ($linkedClassIds) {
                                  $q2->whereNull('fee_group_id')
                                     ->whereIn('class_id', $linkedClassIds);
                              });
                        });
                    } else {
                        // Last resort: update ALL pending fees with this fee_type
                        // across the whole tenant (safe because tenant-scoped)
                        // This handles the case where fee_group_id was never set
                        $query->where(function ($q) use ($group) {
                            $q->where('fee_group_id', $group->id)
                              ->orWhereNull('fee_group_id');
                        });
                    }
                }

                $rows = $query->get();
                foreach ($rows as $sf) {
                    $sf->amount       = $item->amount;
                    $sf->final_amount = $this->calcFinal($item->amount, $sf->discount_type, (float) $sf->discount_value);
                    $sf->due_date     = $item->due_date ?? $sf->due_date;
                    $sf->fee_group_id = $group->id;   // stamp for future
                    $sf->save();
                    $updated++;
                }
            }
        });

        return $updated;
    }

    private function syncGroupItems(FeeGroup $group, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['fee_type_id'])) {
                continue;
            }
            $ft = FeeType::find($item['fee_type_id']);
            FeeGroupItem::create([
                'fee_group_id' => $group->id,
                'fee_type_id'  => $item['fee_type_id'],
                'amount'       => $item['amount'] ?? ($ft?->amount ?? 0),
                'due_date'     => $item['due_date'] ?? null,
            ]);
        }
    }

    public function deleteFeeGroup(FeeGroup $group): void
    {
        $group->update(['is_delete' => 1, 'status' => 0]);
    }

    // ══════════════════════════════════════════════════════════════════
    // ASSIGN FEES TO STUDENTS
    // ══════════════════════════════════════════════════════════════════

    /**
     * Assign a single fee type to one or many students.
     * Called from FeeController::store().
     */
    public function assignFees(array $data): int
    {
        $studentIds = $data['student_ids'] ?? [];
        if (empty($studentIds)) {
            return 0;
        }

        $gross    = (float) $data['amount'];
        $discType = $data['discount_type']  ?? null;
        $discVal  = (float) ($data['discount_value'] ?? 0);
        $final    = $data['final_amount'] ?? $this->calcFinal($gross, $discType, $discVal);

        $count = 0;
        foreach ($studentIds as $sid) {
            $student = User::find($sid);
            if (! $student) continue;

            // BUG FIX: duplicate prevention (same student + fee_type + due_date)
            $exists = StudentFee::where('student_id', $sid)
                ->where('fee_type_id', $data['fee_type_id'])
                ->where('due_date', $data['due_date'] ?? null)
                ->where('is_delete', 0)
                ->exists();

            if ($exists) continue;

            StudentFee::create([
                'student_id'           => $sid,
                'class_id'             => $data['class_id'] ?? $student->class_id,
                'fee_type_id'          => $data['fee_type_id'],
                'fee_group_id'         => $data['fee_group_id'] ?? null,  // track source group
                'academic_session_id'  => $data['academic_session_id'] ?? \App\Models\AcademicSessionModel::getCurrent()?->id,
                'amount'               => $gross,
                'discount_type'        => $discType ?: null,
                'discount_value'       => $discVal,
                'discount_reason'      => $data['discount_reason'] ?? null,
                'final_amount'         => $final,
                'due_date'             => $data['due_date'] ?? null,
                'paid_amount'          => 0,
                'status'               => 'pending',
                'remarks'              => $data['remarks'] ?? null,
                'created_by'           => Auth::id(),
            ]);
            $count++;
        }
        return $count;
    }

    /**
     * Allocate a fee group (all its items) to a set of students.
     * Called from FeeGroupController::allocate().
     */
    /**
     * @param array $dueDateOverrides  [
     *   'global'      => '2026-07-31',   // fallback for all fee types
     *   42            => '2026-06-30',   // fee_type_id 42 gets its own due date
     * ]
     */
    public function allocateGroup(int $groupId, array $studentIds, array $dueDateOverrides = []): int
    {
        $group = FeeGroup::with('itemsWithType')->findOrFail($groupId);
        $count = 0;
        $globalDueDate = $dueDateOverrides['global'] ?? null;

        DB::transaction(function () use ($group, $studentIds, $dueDateOverrides, $globalDueDate, &$count) {
            foreach ($studentIds as $sid) {
                $student = User::find($sid);
                if (!$student) {
                    continue;
                }
                foreach ($group->itemsWithType as $item) {
                    // Resolve due date: per-type override → global → item's own due_date → null
                    $resolvedDueDate = $dueDateOverrides[$item->fee_type_id]
                        ?? $globalDueDate
                        ?? $item->due_date?->toDateString()
                        ?? null;

                    // Skip if this student already has this fee type with same due_date
                    $exists = StudentFee::where('student_id', $sid)
                        ->where('fee_type_id', $item->fee_type_id)
                        ->where('due_date', $resolvedDueDate)
                        ->where('is_delete', 0)
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    // ── SCHOLARSHIP AUTO-APPLY: check if student has active scholarship ──
                    $scholarships      = \App\Models\Scholarship::getActiveForStudent($sid);
                    $totalDiscount     = 0;
                    $discountType      = null;
                    $discountValue     = 0;
                    $discountReason    = null;

                    foreach ($scholarships as $sc) {
                        $d = $sc->calculateDiscount($item->fee_type_id, $item->amount);
                        if ($d > 0) {
                            $totalDiscount  += $d;
                            $discountType    = 'flat';
                            $discountValue  += $d;
                            $discountReason  = ($discountReason ? $discountReason . '; ' : '') . $sc->name;
                        }
                    }

                    $finalAmount = max(0, $item->amount - $totalDiscount);

                    // Auto-detect status: if due date is in the past, mark overdue immediately
                    $initialStatus = 'pending';
                    if ($resolvedDueDate && \Carbon\Carbon::parse($resolvedDueDate)->isPast()) {
                        $initialStatus = 'overdue';
                    }

                    StudentFee::create([
                        'student_id'          => $sid,
                        'class_id'            => $student->class_id,
                        'fee_type_id'         => $item->fee_type_id,
                        'fee_group_id'        => $group->id,
                        'academic_session_id' => $group->academic_session_id ?? \App\Models\AcademicSessionModel::getCurrent()?->id,
                        'amount'              => $item->amount,
                        'discount_type'       => $discountType,
                        'discount_value'      => $discountValue,
                        'discount_reason'     => $discountReason,
                        'final_amount'        => $finalAmount,
                        'due_date'            => $resolvedDueDate,
                        'paid_amount'         => 0,
                        'status'              => $initialStatus,
                        'created_by'          => Auth::id(),
                    ]);

                    // ── AUTO-RECURRING: monthly/quarterly/yearly fees get a schedule ──
                    $feeType = $item->feeType ?? FeeType::find($item->fee_type_id);
                    if ($feeType && in_array($feeType->frequency ?? '', ['monthly', 'quarterly', 'yearly'])) {
                        try {
                            app(RecurringBillingService::class)->createSchoolFeeSchedule(
                                student:   $student,
                                feeType:   $feeType,
                                amount:    $item->amount,
                                startDate: $resolvedDueDate ?? now()->toDateString(),
                                dueDay:    (int) (\Carbon\Carbon::parse($resolvedDueDate ?? now())->day)
                            );
                        } catch (\Throwable $e) {
                            \Log::warning("Recurring schedule skipped (student={$sid}, type={$item->fee_type_id}): " . $e->getMessage());
                        }
                    }

                    $count++;
                }
            }
        });

        return $count;
    }

    // ══════════════════════════════════════════════════════════════════
    // COLLECT PAYMENT (bulk — one submission covers multiple fees)
    // ══════════════════════════════════════════════════════════════════

    /**
     * $payments = [
     *   ['fee_id' => 1, 'paid_amount' => 500, 'discount_type' => 'flat', 'discount_value' => 50],
     *   ...
     * ]
     */
    public function collectPayments(
        int    $studentId,
        array  $payments,
        string $method,
        string $paymentDate,
        string $transactionId = '',
        string $remarks = '',
        string $idempotencyKey = ''   // pass gateway pidx or form submission token
    ): array {
        $updated = [];
        // Receipt number: ONE per payment session (covers all fees paid together)
        $sessionReceiptNo = $this->generateReceiptNo();

        DB::transaction(function () use (
            $studentId, $payments, $method, $paymentDate,
            $transactionId, $remarks, $sessionReceiptNo, $idempotencyKey, &$updated
        ) {
        $receiptNo = $sessionReceiptNo;
            foreach ($payments as $p) {
                $feeId   = (int) ($p['fee_id'] ?? 0);
                $paidNow = (float) ($p['paid_amount'] ?? 0);
                if ($feeId === 0 || $paidNow <= 0) {
                    continue;
                }

                // ── Idempotency guard ─────────────────────────────────────
                // If a key is provided (gateway pidx, form token, etc.) and a
                // payment with that key already exists, skip silently.
                // This prevents double-charging from double-clicks or webhook replays.
                if ($idempotencyKey) {
                    $alreadyProcessed = \App\Models\FeePayment::where('idempotency_key', $idempotencyKey)
                        ->where('student_fee_id', $feeId)
                        ->exists();
                    if ($alreadyProcessed) {
                        \Illuminate\Support\Facades\Log::info("[FeeService] Duplicate payment blocked. key={$idempotencyKey} fee={$feeId}");
                        $updated[] = StudentFee::find($feeId);
                        continue;
                    }
                }
                // ─────────────────────────────────────────────────────────

                /** @var StudentFee $sf */
                $sf = StudentFee::where('student_id', $studentId)
                    ->where('id', $feeId)
                    ->where('is_delete', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$sf || $sf->status === 'paid') {
                    continue;
                }

                // Apply any per-fee discount
                $discType  = $p['discount_type']  ?? null;
                $discVal   = (float) ($p['discount_value'] ?? 0);
                if ($discType && $discVal > 0) {
                    $newFinal = $this->calcFinal($sf->final_amount, $discType, $discVal);
                    $sf->update([
                        'discount_type'  => $discType,
                        'discount_value' => $discVal,
                        'final_amount'   => $newFinal,
                    ]);
                    $sf->refresh();
                }

                // Cap payment at remaining balance
                $balance = $sf->final_amount - $sf->paid_amount;
                $paying  = min($paidNow, $balance);

                // Record individual payment
                FeePayment::create([
                    'student_fee_id'  => $sf->id,
                    'amount'          => $paying,
                    'payment_method'  => $method,
                    'payment_date'    => $paymentDate,
                    'transaction_id'  => $transactionId ?: null,
                    'receipt_no'      => $receiptNo,
                    'idempotency_key' => $idempotencyKey ?: null,
                    'remarks'         => $remarks ?: null,
                    'collected_by'    => Auth::id(),
                ]);

                $account = OfficeAccount::first();
                if ($account && $paying > 0) {
                    $newBalance = (float) $account->current_balance + $paying;
                    $head = OfficeVoucherHead::firstOrCreate(
                        ['name' => 'Student Fee', 'type' => 'income'],
                        ['status' => true]
                    );

                    OfficeTransaction::create([
                        'tenant_id' => tenant('id'),
                        'office_account_id' => $account->id,
                        'office_voucher_head_id' => $head->id,
                        'type' => 'deposit',
                        'ref_no' => $transactionId ?: null,
                        'description' => 'Student fee collection',
                        'pay_via' => $method,
                        'amount' => $paying,
                        'debit' => 0,
                        'credit' => $paying,
                        'balance_after' => $newBalance,
                        'transaction_date' => $paymentDate,
                        'created_by' => Auth::id(),
                    ]);

                    $account->update(['current_balance' => $newBalance]);
                }

                // Update student_fee aggregate
                $newPaid    = $sf->paid_amount + $paying;
                $newStatus  = $newPaid >= $sf->final_amount ? 'paid' : 'partial';
                $sf->update([
                    'paid_amount'    => $newPaid,
                    'status'         => $newStatus,
                    'payment_date'   => $paymentDate,
                    'payment_method' => $method,
                    'transaction_id' => $transactionId ?: $sf->transaction_id,
                    'collected_by'   => Auth::id(),
                ]);

                $updated[] = $sf->fresh();
            }
        });

        return $updated;
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    public function calcFinal(float $amount, ?string $discType, float $discVal): float
    {
        if (!$discType || $discVal <= 0) {
            return $amount;
        }
        $discount = $discType === 'percent'
            ? $amount * ($discVal / 100)
            : $discVal;

        return max(0, round($amount - $discount, 2));
    }

    /** Generate a human-readable receipt number. */
    public function generateReceiptNo(): string
    {
        $last = DB::table('fee_payments')->max('id') ?? 0;
        return 'RCPT-' . str_pad($last + 1, 6, '0', STR_PAD_LEFT);
    }

    /** Generate invoice number for a student. */
    public function generateInvoiceNo(int $studentId): string
    {
        return 'INV-' . str_pad($studentId, 5, '0', STR_PAD_LEFT)
             . '-' . date('Ymd');
    }

    /** Students in a class for dropdowns. */
    public function studentsInClass(int $classId): \Illuminate\Database\Eloquent\Collection
    {
        return User::where('class_id', $classId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
    }

    // ── Refund / Overpayment ──────────────────────────────────────────────────

    /**
     * Process a refund for a student.
     * Creates a fee_refunds record and optionally adjusts the source payment.
     */
    public function processRefund(array $data): \App\Models\FeeRefund
    {
        return DB::transaction(function () use ($data) {
            $refund = \App\Models\FeeRefund::create([
                'tenant_id'       => tenant('id'),
                'student_id'      => $data['student_id'],
                'fee_payment_id'  => $data['fee_payment_id'] ?? null,
                'refund_amount'   => $data['refund_amount'],
                'refund_method'   => $data['refund_method'] ?? 'cash',
                'refunded_at'     => $data['refunded_at'] ?? now(),
                'reason'          => $data['reason'] ?? null,
                'reference_no'    => $data['reference_no'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'processed_by'    => \Illuminate\Support\Facades\Auth::id(),
            ]);

            // If a specific payment is being refunded, log a reversal OfficeTransaction
            if ($data['fee_payment_id'] ?? null) {
                $payment = \App\Models\FeePayment::find($data['fee_payment_id']);
                if ($payment) {
                    $account = \App\Models\OfficeAccount::first();
                    if ($account) {
                        $newBal = (float) $account->current_balance - (float) $data['refund_amount'];
                        \App\Models\OfficeTransaction::create([
                            'tenant_id'         => tenant('id'),
                            'office_account_id' => $account->id,
                            'type'              => 'expense',
                            'amount'            => $data['refund_amount'],
                            'debit'             => $data['refund_amount'],
                            'credit'            => 0,
                            'balance_after'     => $newBal,
                            'description'       => 'Fee refund to student #' . $data['student_id'],
                            'transaction_date'  => now()->toDateString(),
                            'created_by'        => \Illuminate\Support\Facades\Auth::id(),
                        ]);
                        $account->update(['current_balance' => $newBal]);
                    }
                }
            }

            return $refund;
        });
    }

    // ── Invoice Persistence ───────────────────────────────────────────────────

    /**
     * Create a persistent invoice record linking fee_ids + totals.
     * Returns the saved FeeInvoice model.
     */
    public function createInvoice(int $studentId, array $feeIds, bool $includeArrears = true): \App\Models\FeeInvoice
    {
        $fees      = StudentFee::whereIn('id', $feeIds)->get();
        $total     = (float) $fees->sum('final_amount');
        $discount  = (float) $fees->sum('discount_value');
        $net       = max(0, $total - $discount);

        // ── ARREARS: include outstanding balance from PREVIOUS periods ──────
        $arrearsAmount  = 0;
        $arrearsDetails = [];

        if ($includeArrears) {
            $previousUnpaid = StudentFee::where('student_id', $studentId)
                ->where('status', '!=', 'paid')
                ->where('is_delete', 0)
                ->whereNotIn('id', $feeIds)          // not already on this invoice
                ->where('due_date', '<', now()->toDateString()) // past due
                ->get();

            foreach ($previousUnpaid as $pf) {
                $balance = (float) $pf->final_amount - (float) $pf->paid_amount;
                if ($balance > 0) {
                    $arrearsAmount += $balance;
                    $arrearsDetails[] = [
                        'fee_id'   => $pf->id,
                        'label'    => ($pf->feeType?->name ?? 'Fee') . ' (overdue)',
                        'amount'   => $balance,
                        'due_date' => (string) $pf->due_date,
                    ];
                }
            }

            $net += $arrearsAmount;
        }

        $invoiceNo = $this->generateInvoiceNo($studentId);

        return \App\Models\FeeInvoice::create([
            'tenant_id'       => tenant('id'),
            'invoice_no'      => $invoiceNo,
            'student_id'      => $studentId,
            'fee_ids'         => $feeIds,
            'total_amount'    => $total + $arrearsAmount,
            'discount_amount' => $discount,
            'net_amount'      => $net,
            'status'          => 'unpaid',
            'created_by'      => \Illuminate\Support\Facades\Auth::id(),
            'due_date'        => $fees->max('due_date'),
            'notes'           => $arrearsAmount > 0
                ? "Includes Rs. " . number_format($arrearsAmount, 2) . " arrears from " . count($arrearsDetails) . " previous unpaid fee(s)."
                : null,
        ]);
    }

    /**
     * Get arrears summary for a student (unpaid overdue balance).
     */
    public function getArrearsForStudent(int $studentId): array
    {
        $overdue = StudentFee::where('student_id', $studentId)
            ->where('status', '!=', 'paid')
            ->where('is_delete', 0)
            ->where('due_date', '<', now()->toDateString())
            ->with('feeType')
            ->get();

        return [
            'total'   => (float) $overdue->sum(fn ($f) => $f->final_amount - $f->paid_amount),
            'count'   => $overdue->count(),
            'details' => $overdue->map(fn ($f) => [
                'id'       => $f->id,
                'name'     => $f->feeType?->name ?? 'Fee',
                'balance'  => $f->final_amount - $f->paid_amount,
                'due_date' => (string) $f->due_date,
            ])->toArray(),
        ];
    }

    /**
     * Send invoice to parent via selected channel (email/sms/whatsapp).
     * Returns the channel used or null if no parent found.
     */
    public function sendInvoiceToParent(\App\Models\FeeInvoice $invoice, string $channel = 'email'): ?string
    {
        $student = User::with('parents')->find($invoice->student_id);
        if (! $student) return null;

        $parent = $student->parents->first();
        if (! $parent) return null;

        $studentName = trim($student->name . ' ' . $student->last_name);
        $amount      = number_format($invoice->net_amount, 2);
        $invoiceNo   = $invoice->invoice_no;

        try {
            // Use SchoolNotificationService (already built) — no FeeInvoiceMail class needed
            $notifService = app(\App\Services\Notifications\SchoolNotificationService::class);
            $recipients   = collect([$parent])->filter();

            $notifService->alert(
                recipients: $recipients,
                category:   'fee',
                title:      "Fee Invoice #{$invoiceNo}",
                body:       "Invoice for {$studentName}: Rs. {$amount}. Due: " . ($invoice->due_date?->format('d M Y') ?? 'see attached'),
                url:        url("admin/fee/student/{$invoice->student_id}"),
                icon:       'bi-receipt-cutoff',
                tone:       'warning',
            );

            if ($channel === 'sms') {
                \Illuminate\Support\Facades\Log::info("SMS invoice {$invoiceNo} → {$parent->mobile_number} (wire SMS gateway)");
            }

            $invoice->update(['sent_at' => now(), 'sent_via' => $channel]);

            // Also mark each fee as invoice_sent
            StudentFee::whereIn('id', $invoice->fee_ids ?? [])
                ->update(['invoice_sent_at' => now()]);

            return $channel;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("FeeService::sendInvoice failed: " . $e->getMessage());
            return null;
        }
    }

    // ── Canteen Wallet ────────────────────────────────────────────────────────

    /**
     * Load balance into a student's canteen wallet.
     */
    public function loadCanteenWallet(int $studentId, float $amount, string $method = 'cash'): \App\Models\CanteenWallet
    {
        return DB::transaction(function () use ($studentId, $amount, $method) {
            $wallet = \App\Models\CanteenWallet::firstOrCreate(
                ['tenant_id' => tenant('id'), 'student_id' => $studentId],
                ['balance' => 0, 'total_loaded' => 0, 'total_spent' => 0]
            );

            $wallet->increment('balance', $amount);
            $wallet->increment('total_loaded', $amount);

            \App\Models\CanteenTransaction::create([
                'tenant_id'        => tenant('id'),
                'student_id'       => $studentId,
                'wallet_id'        => $wallet->id,
                'type'             => 'load',
                'amount'           => $amount,
                'balance_after'    => $wallet->fresh()->balance,
                'description'      => 'Wallet top-up',
                'payment_method'   => $method,
                'transaction_date' => now()->toDateString(),
                'created_by'       => \Illuminate\Support\Facades\Auth::id(),
            ]);

            return $wallet->fresh();
        });
    }
}
