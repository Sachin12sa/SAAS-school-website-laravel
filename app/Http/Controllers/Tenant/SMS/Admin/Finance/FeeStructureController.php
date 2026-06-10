<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\BusAllotment;
use App\Models\ClassModel;
use App\Models\CoachingFeeSetting;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\HostelAllotment;
use App\Models\User;
use App\Services\Finance\FeeStructureService;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeStructureController extends Controller
{
    public function __construct(
        private FeeStructureService $service,
        private InvoiceService      $invoiceService,
    ) {}

    // ── Main matrix view ────────────────────────────────────────────────────

    public function index()
    {
        $currentSession  = AcademicSessionModel::getCurrent();
        $sessionId       = (int) request('session_id', $currentSession?->id);
        $selectedClassId = (int) request('class_id', 0);
        $selectedClassName = '';

        $classes   = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $sessions  = AcademicSessionModel::orderByDesc('start_date')->get();
        $feeTypes  = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        if ($selectedClassId) {
            $selectedClassName = $classes->firstWhere('id', $selectedClassId)?->name ?? '';
        }

        // Load matrix data for the selected class (fee_type_id → amount)
        $matrixData  = [];   // fee_type_id → amount override
        $enabledFees = [];   // fee_type_id → true (enabled for this class)

        if ($sessionId && $selectedClassId) {
            FeeStructureMatrix::forSession($sessionId)
                ->forClass($selectedClassId)
                ->whereNull('section_id')
                ->whereNull('payment_period_id')
                ->get()
                ->each(function ($e) use (&$matrixData, &$enabledFees) {
                    $matrixData[$e->fee_type_id]  = $e->amount;
                    $enabledFees[$e->fee_type_id] = true;
                });
        }

        // Student counts per class
        $studentCounts = User::where('user_type', 3)->where('is_delete', 0)
            ->selectRaw('class_id, COUNT(*) as cnt')->groupBy('class_id')
            ->pluck('cnt', 'class_id');

        return view('tenant.sms.admin.finance.fee_structure.matrix', compact(
            'classes', 'feeTypes', 'sessions', 'sessionId',
            'selectedClassId', 'selectedClassName', 'matrixData', 'enabledFees', 'studentCounts'
        ));
    }

    // ── Save the entire matrix in one POST ──────────────────────────────────

    public function saveMatrix(Request $request)
    {
        $sessionId      = (int) $request->input('session_id');
        $classId        = (int) $request->input('class_id');
        $enabledFeeIds  = array_keys($request->input('enabled', []));      // fee_type_id[] that are checked
        $amounts        = $request->input('amounts', []);                   // [fee_type_id => amount]
        $setAllGrades   = array_keys($request->input('set_all_grades', [])); // fee_type_id[] → apply to ALL classes

        $allClasses = ClassModel::where('is_delete', 0)->where('status', 0)->pluck('id')->toArray();
        $saved = 0;

        DB::transaction(function () use (
            $sessionId, $classId, $enabledFeeIds, $amounts, $setAllGrades, $allClasses, &$saved
        ) {
            // First: clear ALL matrix entries for this class+session (rebuild fresh)
            FeeStructureMatrix::where('academic_session_id', $sessionId)
                ->where('class_id', $classId)
                ->whereNull('section_id')
                ->whereNull('payment_period_id')
                ->delete();

            foreach ($enabledFeeIds as $feeTypeId) {
                $amount  = isset($amounts[$feeTypeId]) && $amounts[$feeTypeId] !== ''
                    ? round((float)$amounts[$feeTypeId], 2)
                    : (float)(FeeType::find($feeTypeId)?->amount ?? 0);

                // Save for this class
                FeeStructureMatrix::create([
                    'fee_type_id'         => $feeTypeId,
                    'class_id'            => $classId,
                    'section_id'          => null,
                    'academic_session_id' => $sessionId,
                    'payment_period_id'   => null,
                    'amount'              => $amount,
                ]);
                $saved++;

                // If "Set for all grades" is checked, apply to every class
                if (in_array($feeTypeId, $setAllGrades)) {
                    foreach ($allClasses as $cid) {
                        if ($cid == $classId) continue; // already saved above
                        FeeStructureMatrix::updateOrCreate(
                            [
                                'fee_type_id'         => $feeTypeId,
                                'class_id'            => $cid,
                                'section_id'          => null,
                                'academic_session_id' => $sessionId,
                                'payment_period_id'   => null,
                            ],
                            ['amount' => $amount]
                        );
                        $saved++;
                    }
                }
            }
        });

        $forWhom = $classId ? "class" : "all classes";
        return redirect()->route('admin.finance.fee-structure.index', [
            'session_id' => $sessionId,
            'class_id'   => $classId,
        ])->with('success', "Fee structure saved for {$forWhom} ({$saved} entries).");
    }

    // ── Set same amount for all classes for one fee type (AJAX-friendly) ───

    public function setForAll(Request $request)
    {
        $request->validate([
            'session_id'  => 'required|integer',
            'fee_type_id' => 'required|exists:fee_types,id',
            'amount'      => 'required|numeric|min:0',
        ]);

        $count = $this->service->setForAllGrades(
            $request->input('fee_type_id'),
            $request->input('session_id'),
            $request->input('amount'),
        );

        return redirect()->route('admin.finance.fee-structure.index', [
            'session_id' => $request->input('session_id'),
        ])->with('success', "Amount set for {$count} classes.");
    }

    // ── Clone structure to new session ──────────────────────────────────────

    public function cloneToSession(Request $request)
    {
        $request->validate([
            'from_session_id' => 'required|integer',
            'to_session_id'   => 'required|integer|different:from_session_id',
        ]);

        $count = $this->service->cloneToSession(
            $request->input('from_session_id'),
            $request->input('to_session_id'),
        );

        return redirect()->route('admin.finance.fee-structure.index', [
            'session_id' => $request->input('to_session_id'),
        ])->with('success', "{$count} fee structure entries cloned to new session.");
    }

    // ══ INVOICE HUB ═════════════════════════════════════════════════════════

    /**
     * Invoice hub — student selector + bulk action panel.
     */
    public function invoiceHub()
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $sessionId      = (int) request('session_id', $currentSession?->id);
        $classId        = (int) request('class_id', 0);

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $feeGroups= FeeGroup::where('is_delete', 0)->with('items.feeType')->orderBy('name')->get();

        $students = collect();
        if ($classId) {
            $students = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->where('class_id', $classId)
                ->with('myClass:id,name')
                ->orderBy('name')
                ->get();
        }

        // Load matrix for the session + class to show fee preview
        $matrixData = [];
        if ($sessionId && $classId) {
            FeeStructureMatrix::forSession($sessionId)
                ->forClass($classId)
                ->whereNull('section_id')
                ->whereNull('payment_period_id')
                ->get()
                ->each(fn ($e) => $matrixData[$e->fee_type_id] = $e->amount);
        }

        // Load available payment periods for this session (for invoice period selector)
        $paymentPeriods = \App\Models\Finance\PaymentPeriod::forSession($sessionId)
            ->ordered()
            ->get();

        // Load active discounts from registry (for invoice discount selector)
        $discountOptions = \App\Models\Finance\DiscountRegistry::active()
            ->orderBy('name')
            ->get();

        return view('tenant.sms.admin.finance.fee_structure.invoice_hub', compact(
            'sessions', 'classes', 'feeTypes', 'feeGroups',
            'students', 'sessionId', 'classId', 'matrixData',
            'paymentPeriods', 'discountOptions'
        ));
    }

    // ── Bulk generate invoices for selected students ─────────────────────────

    public function bulkGenerateInvoices(Request $request)
    {
        $data = $request->validate([
            'student_ids'          => 'required|array|min:1',
            'student_ids.*'        => 'exists:users,id',
            'session_id'           => 'nullable|exists:academic_sessions,id',
            'payment_period_id'    => 'nullable|exists:payment_periods,id',
            'discount_registry_id' => 'nullable|exists:discount_registry,id',
            'include_hostel'       => 'nullable|boolean',
            'include_transport'    => 'nullable|boolean',
            'include_coaching'     => 'nullable|boolean',
        ]);

        $sessionId        = $data['session_id'] ?? AcademicSessionModel::getCurrent()?->id;
        $paymentPeriodId  = $data['payment_period_id'] ?? null;
        $discountRegistryId = $data['discount_registry_id'] ?? null;

        // Load the discount registry entry if selected
        $discountEntry = $discountRegistryId
            ? \App\Models\Finance\DiscountRegistry::find($discountRegistryId)
            : null;

        $includeHostel    = $request->boolean('include_hostel');
        $includeTransport = $request->boolean('include_transport');
        $includeCoaching  = $request->boolean('include_coaching');

        // Pre-load coaching settings (one per type)
        $coachingSettings = CoachingFeeSetting::where('is_active', true)->get()->keyBy('coaching_type');

        $created = 0;
        $skipped = 0;
        $errors  = [];

        DB::transaction(function () use (
            $data, $sessionId, $paymentPeriodId, $discountEntry,
            $includeHostel, $includeTransport, $includeCoaching,
            $coachingSettings, &$created, &$skipped, &$errors
        ) {
            foreach ($data['student_ids'] as $studentId) {
                // Skip if student already has a draft invoice for this session
                $existingDraft = Invoice::forStudent($studentId)
                    ->where('status', 'draft')
                    ->when($sessionId, fn ($q) => $q->forSession($sessionId))
                    ->exists();

                if ($existingDraft) {
                    $skipped++;
                    continue;
                }

                try {
                    // Create draft — set payment_period_id if selected
                    $invoice = $this->invoiceService->createDraft($studentId, $sessionId, $paymentPeriodId);
                    $student = User::find($studentId);
                    $classId = $student?->class_id;
                    $sort    = 0;

                    // ── 1. Academic fees from fee structure matrix ─────────────
                    if ($classId && $sessionId) {
                        $matrixEntries = FeeStructureMatrix::forSession($sessionId)
                            ->forClass($classId)
                            ->whereNull('section_id')
                            ->whereNull('payment_period_id')
                            ->get();

                        foreach ($matrixEntries as $entry) {
                            $feeType = FeeType::find($entry->fee_type_id);
                            if (!$feeType || $feeType->is_delete) continue;

                            $baseAmount = (float) $entry->amount;

                            // Apply discount if selected and fee type is discountable
                            $discountAmount = 0;
                            if ($discountEntry && $feeType->is_discountable) {
                                $discountAmount = $discountEntry->calculateDiscount($baseAmount, $feeType->id);
                            }
                            $netAmount = max(0, round($baseAmount - $discountAmount, 2));

                            InvoiceLine::create([
                                'fee_invoice_id'   => $invoice->id,
                                'fee_type_id'      => $feeType->id,
                                'description'      => $feeType->name,
                                'quantity'         => 1,
                                'unit_amount'      => $baseAmount,
                                'discount_amount'  => $discountAmount,
                                'net_amount'       => $netAmount,
                                'sort_order'       => $sort++,
                                'line_type'        => 'regular',
                                'payment_period_id'=> $paymentPeriodId,
                            ]);
                        }
                    }

                    // ── 2. Hostel fee (if student has active hostel allotment) ──
                    if ($includeHostel) {
                        $hostelAllotment = HostelAllotment::where('student_id', $studentId)
                            ->where('status', 'Active')
                            ->with(['room', 'hostel'])
                            ->first();

                        if ($hostelAllotment) {
                            $roomFee = (float) ($hostelAllotment->room?->monthly_fee ?? 0);
                            if ($roomFee > 0) {
                                $hostelName = $hostelAllotment->hostel?->name ?? 'Hostel';
                                $roomNo     = $hostelAllotment->room?->room_no ?? '';
                                InvoiceLine::create([
                                    'fee_invoice_id'  => $invoice->id,
                                    'fee_type_id'     => null,
                                    'description'     => "Hostel Fee — {$hostelName}" . ($roomNo ? " (Room {$roomNo})" : ''),
                                    'quantity'        => 1,
                                    'unit_amount'     => $roomFee,
                                    'discount_amount' => 0,
                                    'net_amount'      => $roomFee,
                                    'sort_order'      => $sort++,
                                    'line_type'       => 'additional',
                                ]);
                            }
                        }
                    }

                    // ── 3. Transport fee (if student has active bus allotment) ──
                    if ($includeTransport) {
                        $busAllotment = BusAllotment::where('student_id', $studentId)
                            ->where('status', 1)
                            ->with(['stop', 'route'])
                            ->first();

                        if ($busAllotment) {
                            $busFee = (float) $busAllotment->effective_fee;
                            if ($busFee > 0) {
                                $stopName = $busAllotment->stop?->name ?? $busAllotment->route?->name ?? 'Transport';
                                InvoiceLine::create([
                                    'fee_invoice_id'  => $invoice->id,
                                    'fee_type_id'     => null,
                                    'description'     => "Transport Fee — {$stopName}",
                                    'quantity'        => 1,
                                    'unit_amount'     => $busFee,
                                    'discount_amount' => 0,
                                    'net_amount'      => $busFee,
                                    'sort_order'      => $sort++,
                                    'line_type'       => 'additional',
                                ]);
                            }
                        }
                    }

                    // ── 4. Coaching fee (if student is enrolled) ──────────────
                    if ($includeCoaching && $student?->coaching_center && $student->coaching_center !== 'none') {
                        $coachingSetting = $coachingSettings->get($student->coaching_center);
                        $coachingFee = (float) ($coachingSetting?->monthly_amount ?? 0);
                        if ($coachingFee > 0) {
                            InvoiceLine::create([
                                'fee_invoice_id'  => $invoice->id,
                                'fee_type_id'     => null,
                                'description'     => 'Coaching Fee — ' . ucfirst($student->coaching_center),
                                'quantity'        => 1,
                                'unit_amount'     => $coachingFee,
                                'discount_amount' => 0,
                                'net_amount'      => $coachingFee,
                                'sort_order'      => $sort++,
                                'line_type'       => 'additional',
                            ]);
                        }
                    }

                    $invoice->recalculate();
                    $created++;

                } catch (\Throwable $e) {
                    $errors[] = "Student #{$studentId}: " . $e->getMessage();
                }
            }
        });

        $msg = "Generated {$created} draft invoice(s).";
        if ($skipped > 0) $msg .= " Skipped {$skipped} (already have a draft).";

        return redirect()->route('admin.finance.fee-structure.invoice-hub', [
            'session_id' => $sessionId,
            'class_id'   => request('class_id'),
        ])->with(empty($errors) ? 'success' : 'error',
            $msg . (empty($errors) ? '' : ' Errors: ' . implode('; ', array_slice($errors, 0, 3)))
        );
    }
}
