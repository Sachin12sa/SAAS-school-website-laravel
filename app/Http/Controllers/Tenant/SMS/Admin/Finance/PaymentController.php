<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\BankProfile;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\Finance\PaymentMethodMapping;
use App\Services\Finance\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $service) {}

    /**
     * Show the payment collection form for an invoice.
     */
    public function collectForm(Invoice $invoice)
    {
        if (!$invoice->isPayable()) {
            return redirect()->route('admin.finance.invoices.show', $invoice)
                ->with('error', "Invoice {$invoice->invoice_no} is not payable (status: {$invoice->status}).");
        }

        $invoice->load(['lines.feeType', 'student', 'payments']);
        $paymentMethods = PaymentMethodMapping::active()->ordered()->get();
        $bankProfiles   = BankProfile::active()->orderByDesc('is_primary')->get();

        return view('tenant.sms.admin.finance.payments.collect', compact('invoice', 'paymentMethods', 'bankProfiles'));
    }

    /**
     * Process the payment submission.
     */
    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount'                => 'required|numeric|min:0.01',
            'payment_method_key'    => 'required|string|max:30',
            'bank_profile_id'       => 'nullable|exists:bank_profiles,id',
            'transaction_reference' => 'nullable|string|max:255',
            'payment_date'          => 'required|date',
            'notes'                 => 'nullable|string|max:500',
        ]);

        try {
            $payment = $this->service->processPayment(
                invoiceId:      $invoice->id,
                amount:         $data['amount'],
                methodKey:      $data['payment_method_key'],
                paymentDate:    \Carbon\Carbon::parse($data['payment_date']),
                bankProfileId:  $data['bank_profile_id'] ?? null,
                transactionRef: $data['transaction_reference'] ?? null,
                notes:          $data['notes'] ?? null,
            );

            return redirect()->route('admin.finance.payments.receipt', $payment)
                ->with('success', "Payment of Rs. " . number_format($data['amount'], 2) . " recorded. Receipt: {$payment->receipt_no}");
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Show receipt for a payment.
     */
    public function receipt(Payment $payment)
    {
        $receiptData = $this->service->generateReceipt($payment->id);
        return view('tenant.sms.admin.finance.payments.receipt', $receiptData);
    }

    /**
     * Print-only receipt view (no header/footer chrome).
     */
    public function receiptPrint(Payment $payment)
    {
        $receiptData = $this->service->generateReceipt($payment->id);
        return view('tenant.sms.admin.finance.payments.receipt_print', $receiptData);
    }

    // ── Quick Payment form (find invoice by student/no and pay instantly) ────

    public function quickForm()
    {
        $methods = PaymentMethodMapping::active()->ordered()->get();
        return view('tenant.sms.admin.finance.payments.quick', compact('methods'));
    }

    public function quickStore(Request $request)
    {
        $data = $request->validate([
            'invoice_no_or_student' => 'required|string',
            'amount'                => 'required|numeric|min:0.01',
            'payment_method_key'    => 'required|string',
            'payment_date'          => 'required|date',
            'notes'                 => 'nullable|string',
        ]);

        // Find invoice by number or student admission
        $invoice = Invoice::where('invoice_no', $data['invoice_no_or_student'])
            ->orWhereHas('student', fn ($q) => $q->where('admission_number', $data['invoice_no_or_student']))
            ->whereIn('status', ['published', 'partial'])
            ->orderByDesc('created_at')
            ->first();

        if (!$invoice) {
            return back()->withInput()->with('error', 'No payable invoice found for: ' . $data['invoice_no_or_student']);
        }

        try {
            $payment = $this->service->processPayment(
                $invoice->id, $data['amount'], $data['payment_method_key'],
                \Carbon\Carbon::parse($data['payment_date']), null, null, null, null, null, $data['notes'] ?? null
            );
            return redirect()->route('admin.finance.payments.receipt', $payment)
                ->with('success', "Quick payment of Rs. " . number_format($data['amount'], 2) . " recorded. Receipt: {$payment->receipt_no}");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    // ── Search payment by receipt/student ────────────────────────────────────

    public function search()
    {
        $q       = request('q', '');
        $results = collect();

        if (strlen($q) >= 2) {
            $results = \App\Models\Finance\Payment::with(['invoice', 'student:id,name,admission_number'])
                ->where(function ($query) use ($q) {
                    $query->where('receipt_no', 'like', "%{$q}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                            ->orWhere('admission_number', 'like', "%{$q}%"));
                })
                ->orderByDesc('payment_date')->limit(50)->get();
        }

        return view('tenant.sms.admin.finance.payments.search_page', compact('q', 'results'));
    }

    // ── Refund form + store ───────────────────────────────────────────────────

    public function refundForm()
    {
        $recentPayments = \App\Models\Finance\Payment::with(['invoice', 'student:id,name,admission_number'])
            ->orderByDesc('payment_date')->limit(20)->get();
        $methods = PaymentMethodMapping::active()->ordered()->get();
        return view('tenant.sms.admin.finance.payments.refund_form', compact('recentPayments', 'methods'));
    }

    public function refundStore(Request $request)
    {
        $data = $request->validate([
            'payment_id' => 'required|exists:fee_payments_v2,id',
            'amount'     => 'required|numeric|min:0.01',
            'reason'     => 'required|string|max:500',
        ]);

        $payment = \App\Models\Finance\Payment::findOrFail($data['payment_id']);

        if (round($data['amount'], 2) !== round((float) $payment->amount, 2)) {
            return back()->withInput()->with('error', 'Only full refunds are supported to maintain accounting integrity.');
        }

        // Reverse the journal entry if it exists
        if ($payment->journal_entry_id) {
            app(\App\Services\Finance\AccountingService::class)->reverseEntry(
                $payment->journal_entry_id, 
                "Refund for payment {$payment->receipt_no}: " . $data['reason']
            );
        }

        // Reduce invoice paid_amount and update status
        $invoice = $payment->invoice;
        if ($invoice) {
            $newPaid    = max(0, round((float)$invoice->paid_amount - (float)$payment->amount, 2));
            $newBalance = round((float)$invoice->net_amount - $newPaid, 2);
            $newStatus  = $newPaid <= 0 ? 'published' : ($newPaid < (float)$invoice->net_amount ? 'partial' : 'paid');
            $invoice->update(['paid_amount' => $newPaid, 'balance' => $newBalance, 'status' => $newStatus]);
        }

        // Delete the payment record (simple refund — no v2 refund model yet)
        $receiptNo = $payment->receipt_no;
        $payment->delete();

        return redirect()->route('admin.finance.payments.index')
            ->with('success', "Refund processed for receipt {$receiptNo}. Rs. " . number_format($data['amount'], 2) . " returned.");
    }

    /**
     * Payment hub — two tabs:
     *   collect: show published/partial invoices needing payment
     *   history: show past payment records
     */
    public function index()
    {
        $tab       = request('tab', 'collect');
        $sessionId = (int) request('session_id', \App\Models\AcademicSessionModel::getCurrent()?->id);
        $methods   = PaymentMethodMapping::active()->ordered()->get();
        $sessions  = \App\Models\AcademicSessionModel::orderByDesc('start_date')->get();
        $classes   = \App\Models\ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();

        // ── Stats (always shown) ──────────────────────────────────────────
        $todayTotal    = Payment::whereDate('payment_date', today())->sum('amount');
        $monthTotal    = Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)->sum('amount');
        $unpaidCount   = Invoice::whereIn('status', ['published', 'partial'])->count();
        $totalOutstanding = Invoice::whereIn('status', ['published', 'partial'])->sum('balance');

        // ── Tab: Collect — show unpaid/partial invoices ───────────────────
        $pendingInvoices = Invoice::with([
                'student:id,name,admission_number,class_id',
                'classModel:id,name',
            ])
            ->whereIn('status', request('inv_status') ? [request('inv_status')] : ['published', 'partial'])
            ->when($sessionId, fn ($q) => $q->forSession($sessionId))
            ->when(request('class_id'), fn ($q) => $q->where('class_id', request('class_id')))
            ->when(request('q'), fn ($q) => $q->whereHas('student', fn ($sq) => $sq
                ->where('name', 'like', '%' . request('q') . '%')
                ->orWhere('admission_number', 'like', '%' . request('q') . '%')))
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        // ── Tab: History — show collected payments ────────────────────────
        $payments = Payment::with([
                'invoice:id,invoice_no',
                'student:id,name,admission_number',
                'collector:id,name',
            ])
            ->when(request('method'),       fn ($q) => $q->byMethod(request('method')))
            ->when(request('date_from') && request('date_to'),
                fn ($q) => $q->forDateRange(request('date_from'), request('date_to')))
            ->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('tenant.sms.admin.finance.payments.index', compact(
            'tab', 'sessions', 'classes', 'methods',
            'todayTotal', 'monthTotal', 'unpaidCount', 'totalOutstanding',
            'pendingInvoices', 'payments', 'sessionId'
        ));
    }
}
