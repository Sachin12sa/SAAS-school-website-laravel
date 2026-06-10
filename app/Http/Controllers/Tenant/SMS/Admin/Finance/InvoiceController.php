<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeGroup;
use App\Models\Finance\DiscountRegistry;
use App\Models\Finance\Invoice;
use App\Models\Finance\PaymentPeriod;
use App\Models\Finance\StudentDiscount;
use App\Models\FeeType;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $service) {}

    // ── List all invoices with filters ───────────────────────────────────────

    public function index()
    {
        $invoices = Invoice::with([
                'student:id,name,admission_number,class_id',
                'classModel:id,name',
                'paymentPeriod:id,name',
            ])
            ->when(request('student_id'), fn ($q) => $q->forStudent(request('student_id')))
            ->when(request('status'),     fn ($q) => $q->where('status', request('status')))
            ->when(request('session_id'), fn ($q) => $q->forSession(request('session_id')))
            ->when(request('class_id'),   fn ($q) => $q->where('class_id', request('class_id')))
            ->when(request('overdue'),    fn ($q) => $q->overdue())
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        // Stats
        $stats = [
            'draft'     => Invoice::where('status', 'draft')->count(),
            'published' => Invoice::where('status', 'published')->count(),
            'partial'   => Invoice::where('status', 'partial')->count(),
            'paid'      => Invoice::where('status', 'paid')->count(),
            'overdue'   => Invoice::overdue()->count(),
        ];

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();

        // Resolve selected student name for the filter badge
        $selectedStudentName = null;
        if (request('student_id')) {
            $selectedStudentName = User::find(request('student_id'))?->name;
        }

        // For bulk action modals — fee types from system + active discounts
        $feeTypesForModal = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get(['id','name','amount','fee_category']);
        $discountsForModal = \App\Models\Finance\DiscountRegistry::active()->orderBy('name')->get(['id','name','value_type','value','scope']);

        return view('tenant.sms.admin.finance.invoices.list',
            compact('invoices', 'stats', 'sessions', 'classes', 'selectedStudentName', 'feeTypesForModal', 'discountsForModal')
        );
    }

    // ── Student search AJAX ──────────────────────────────────────────────────

    public function studentSearch(Request $request)
    {
        $q       = $request->input('q', '');
        $classId = $request->input('class_id');

        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->when($q, fn ($query) => $query->where(function ($q2) use ($q) {
                $q2->where('name', 'like', "%{$q}%")
                   ->orWhere('admission_number', 'like', "%{$q}%");
            }))
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->with('myClass:id,name')
            ->select('id', 'name', 'admission_number', 'class_id')
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn ($s) => [
                'id'               => $s->id,
                'name'             => $s->name,
                'admission_number' => $s->admission_number,
                'class_name'       => $s->myClass?->name,
            ]);

        return response()->json($students);
    }

    // ── Student billing sheet (overview) ────────────────────────────────────

    public function billingSheet(int $studentId)
    {
        $data     = $this->service->getStudentBillingSheet($studentId);
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $feeGroups = FeeGroup::where('is_delete', 0)
            ->with('items.feeType')
            ->orderBy('name')
            ->get();
        $currentSession = AcademicSessionModel::getCurrent();
        $periods = $currentSession
            ? PaymentPeriod::forSession($currentSession->id)->ordered()->get()
            : collect();
        $activeDiscounts = StudentDiscount::forStudent($studentId)
            ->activeAssignments()
            ->with('discountRegistry')
            ->get()
            ->filter(fn ($sd) => $sd->discountRegistry?->is_active);

        return view('tenant.sms.admin.finance.invoices.billing_sheet',
            array_merge($data, compact('feeTypes', 'feeGroups', 'periods', 'activeDiscounts'))
        );
    }

    // ── Create draft then redirect to editor ────────────────────────────────

    public function createDraft(Request $request, int $studentId)
    {
        $data = $request->validate([
            'session_id' => 'nullable|exists:academic_sessions,id',
            'period_id'  => 'nullable|exists:payment_periods,id',
        ]);

        $invoice = $this->service->createDraft($studentId, $data['session_id'] ?? null, $data['period_id'] ?? null);

        return redirect()->route('admin.finance.invoices.edit', $invoice)
            ->with('success', "Draft invoice {$invoice->invoice_no} created. Add fee lines and publish when ready.");
    }

    // ── Edit draft invoice (the invoice editor workspace) ───────────────────

    public function edit(Invoice $invoice)
    {
        if (!$invoice->isDraft()) {
            return redirect()->route('admin.finance.invoices.show', $invoice)
                ->with('info', "Invoice {$invoice->invoice_no} is already {$invoice->status}.");
        }

        $invoice->load(['lines.feeType', 'student.myClass', 'paymentPeriod']);
        $feeTypes  = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $feeGroups = FeeGroup::where('is_delete', 0)->with('items.feeType')->orderBy('name')->get();
        $session   = AcademicSessionModel::find($invoice->academic_session_id);
        $periods   = $session
            ? PaymentPeriod::forSession($session->id)->ordered()->get()
            : collect();
        $activeDiscounts = StudentDiscount::forStudent($invoice->student_id)
            ->activeAssignments()
            ->with('discountRegistry')
            ->get()
            ->filter(fn ($sd) => $sd->discountRegistry?->is_active);

        return view('tenant.sms.admin.finance.invoices.billing_sheet',
            compact('invoice', 'feeTypes', 'feeGroups', 'periods', 'activeDiscounts')
        );
    }

    // ── Add fee type line ────────────────────────────────────────────────────

    public function addLine(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'fee_type_id' => 'required|exists:fee_types,id',
            'amount'      => 'nullable|numeric|min:0',
            'period_id'   => 'nullable|exists:payment_periods,id',
        ]);

        try {
            $this->service->addLine($invoice->id, $data['fee_type_id'], $data['amount'] ?? null, $data['period_id'] ?? null);
            return back()->with('success', 'Fee line added.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ── Add all items from a fee group ───────────────────────────────────────

    public function addGroup(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['fee_group_id' => 'required|exists:fee_groups,id']);

        $group = FeeGroup::with('items.feeType')->findOrFail($data['fee_group_id']);
        $count = 0;

        foreach ($group->items as $item) {
            if (!$item->feeType || $item->feeType->is_delete) {
                continue;
            }
            try {
                $this->service->addLine($invoice->id, $item->fee_type_id, (float) $item->amount);
                $count++;
            } catch (\Throwable) {
                // skip duplicate lines silently
            }
        }

        return back()->with('success', "{$count} fee line(s) added from group '{$group->name}'.");
    }

    // ── Add custom free-text line ────────────────────────────────────────────

    public function addCustomLine(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0.01',
        ]);

        try {
            $this->service->addCustomLine($invoice->id, $data['description'], $data['amount']);
            return back()->with('success', 'Custom fee line added.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ── Remove a line from draft ─────────────────────────────────────────────

    public function removeLine(Invoice $invoice, int $lineId)
    {
        try {
            $this->service->removeLine($lineId);
            return back()->with('success', 'Line removed.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ── Publish draft ────────────────────────────────────────────────────────

    public function publish(Invoice $invoice)
    {
        try {
            $published = $this->service->publish($invoice->id);
            return redirect()->route('admin.finance.invoices.show', $published)
                ->with('success', "Invoice {$published->invoice_no} published. You can now collect payment or print.");
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ── Show published invoice ───────────────────────────────────────────────

    public function show(Invoice $invoice)
    {
        $invoice->load(['lines.feeType', 'student.myClass', 'payments.collector', 'paymentPeriod', 'academicSession']);
        return view('tenant.sms.admin.finance.invoices.detail', compact('invoice'));
    }

    // ── Print view ───────────────────────────────────────────────────────────

    public function print(Invoice $invoice)
    {
        $invoice->load(['lines.feeType', 'student.myClass', 'payments', 'paymentPeriod', 'academicSession']);
        $bankProfiles = \App\Models\Finance\BankProfile::active()->where('is_primary', true)->first();
        return view('tenant.sms.admin.finance.invoices.print', compact('invoice', 'bankProfiles'));
    }

    // ── Bulk Actions ─────────────────────────────────────────────────────────

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'action'               => 'required|in:publish,void,add_fee,add_discount,set_due_date',
            'invoice_ids'          => 'required|array|min:1',
            'invoice_ids.*'        => 'exists:fee_invoices_v2,id',
            // Add Fee — from system fee types
            'fee_type_id'          => 'nullable|exists:fee_types,id',
            'fee_amount_override'  => 'nullable|numeric|min:0',   // optional override
            // Add Discount — from discount registry
            'discount_registry_id' => 'nullable|exists:discount_registry,id',
            // Set due date
            'due_date'             => 'nullable|date',
        ]);

        $ids    = $data['invoice_ids'];
        $action = $data['action'];
        $done   = 0;
        $errors = [];

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $ids, $action, &$done, &$errors) {
            foreach ($ids as $invoiceId) {
                try {
                    $invoice = Invoice::findOrFail($invoiceId);

                    match ($action) {

                        'publish' => (function () use ($invoice, &$done) {
                            if (!$invoice->isDraft()) return;
                            if ($invoice->lines()->count() === 0) return; // skip empty
                            $this->service->publish($invoice->id);
                            $done++;
                        })(),

                        'void' => (function () use ($invoice, $invoiceId, &$done, &$errors) {
                            // Drafts are deleted outright.
                            if ($invoice->isDraft()) {
                                $invoice->lines()->delete();
                                $invoice->delete();
                                $done++;
                                return;
                            }
                            // Already cancelled — nothing to do.
                            if ($invoice->isCancelled()) {
                                return;
                            }
                            // Published invoices that have been paid (fully/partly) cannot be
                            // voided — a credit note must be issued instead.
                            if ($invoice->isPaid() || $invoice->isPartial()) {
                                $errors[] = "Invoice #{$invoiceId}: has payments — issue a credit note instead of voiding.";
                                return;
                            }
                            // Published & unpaid → cancel it (keeps the record, reverses any ledger entry).
                            $this->service->cancel($invoice->id, 'Voided from invoice list');
                            $done++;
                        })(),

                        'add_fee' => (function () use ($invoice, $data, &$done) {
                            // Use system fee type
                            $feeTypeId = $data['fee_type_id'] ?? null;
                            if (!$feeTypeId) return;

                            $feeType = FeeType::find($feeTypeId);
                            if (!$feeType) return;

                            // Use override amount if provided, else fee type default
                            $amount = isset($data['fee_amount_override']) && $data['fee_amount_override'] > 0
                                ? (float) $data['fee_amount_override']
                                : (float) $feeType->amount;

                            if ($amount <= 0) return;

                            \App\Models\Finance\InvoiceLine::create([
                                'fee_invoice_id'  => $invoice->id,
                                'fee_type_id'     => $feeType->id,
                                'description'     => $feeType->name,
                                'quantity'        => 1,
                                'unit_amount'     => $amount,
                                'discount_amount' => 0,
                                'net_amount'      => $amount,
                                'sort_order'      => ($invoice->lines()->max('sort_order') ?? 0) + 1,
                                'line_type'       => 'additional',
                            ]);
                            $invoice->recalculate();
                            $done++;
                        })(),

                        'add_discount' => (function () use ($invoice, $data, &$done) {
                            // Use discount from registry
                            $registryId = $data['discount_registry_id'] ?? null;
                            if (!$registryId) return;

                            $discountEntry = \App\Models\Finance\DiscountRegistry::find($registryId);
                            if (!$discountEntry) return;

                            foreach ($invoice->lines()->get() as $line) {
                                // Only apply to discountable fee types
                                if ($line->fee_type_id) {
                                    $feeType = FeeType::find($line->fee_type_id);
                                    if ($feeType && !$feeType->is_discountable) continue;
                                }

                                $disc = $discountEntry->calculateDiscount(
                                    (float) $line->net_amount,
                                    $line->fee_type_id ?? 0
                                );
                                if ($disc <= 0) continue;

                                $newNet = max(0, round((float)$line->net_amount - $disc, 2));
                                $line->update([
                                    'discount_amount' => round((float)$line->discount_amount + $disc, 2),
                                    'net_amount'      => $newNet,
                                ]);
                            }
                            $invoice->recalculate();
                            $done++;
                        })(),

                        'set_due_date' => (function () use ($invoice, $data, &$done) {
                            if (empty($data['due_date'])) return;
                            $invoice->update(['due_date' => $data['due_date']]);
                            $done++;
                        })(),

                        default => null,
                    };
                } catch (\Throwable $e) {
                    $errors[] = "Invoice #{$invoiceId}: " . $e->getMessage();
                }
            }
        });

        $msg = match ($action) {
            'publish'      => "Published {$done} invoice(s).",
            'void'         => "Voided / cancelled {$done} invoice(s).",
            'add_fee'      => "Custom fee added to {$done} invoice(s).",
            'add_discount' => "Discount applied to {$done} invoice(s).",
            'set_due_date' => "Due date set on {$done} invoice(s).",
            default        => "{$done} invoice(s) updated.",
        };

        if (!empty($errors)) {
            $msg .= ' Some errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return redirect()->back()->with(empty($errors) ? 'success' : 'error', $msg);
    }

    // ── Search invoices ──────────────────────────────────────────────────────

    public function search()
    {
        $q       = request('q', '');
        $results = collect();

        if (strlen($q) >= 2) {
            $results = Invoice::with(['student:id,name,admission_number', 'classModel:id,name'])
                ->where(function ($query) use ($q) {
                    $query->where('invoice_no', 'like', "%{$q}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                            ->orWhere('admission_number', 'like', "%{$q}%"));
                })
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
        }

        return view('tenant.sms.admin.finance.invoices.search', compact('q', 'results'));
    }

    // ── Cancel ───────────────────────────────────────────────────────────────

    public function cancel(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);

        try {
            $this->service->cancel($invoice->id, $data['reason']);
            return redirect()->route('admin.finance.invoices.show', $invoice)->with('success', 'Invoice cancelled.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
