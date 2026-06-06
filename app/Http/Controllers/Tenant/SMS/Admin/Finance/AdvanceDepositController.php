<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\AdvanceDeposit;
use App\Models\Finance\BankProfile;
use App\Models\Finance\Invoice;
use App\Models\Finance\PaymentMethodMapping;
use App\Models\User;
use App\Services\Finance\AdvanceDepositService;
use Illuminate\Http\Request;

class AdvanceDepositController extends Controller
{
    public function __construct(private AdvanceDepositService $service) {}

    public function index()
    {
        $deposits = AdvanceDeposit::with('student:id,name,admission_number')
            ->when(request('student_id'), fn ($q) => $q->forStudent(request('student_id')))
            ->when(request('status'),     fn ($q) => $q->where('status', request('status')))
            ->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $totalHeld = AdvanceDeposit::withBalance()->sum('remaining_amount');

        return view('tenant.sms.admin.finance.advance_deposits.index', compact('deposits', 'totalHeld'));
    }

    public function create()
    {
        $paymentMethods = PaymentMethodMapping::active()->ordered()->get();
        $bankProfiles   = BankProfile::active()->get();
        return view('tenant.sms.admin.finance.advance_deposits.create', compact('paymentMethods', 'bankProfiles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id'      => 'required|exists:users,id',
            'amount'          => 'required|numeric|min:1',
            'payment_method_key' => 'required|string|max:30',
            'bank_profile_id' => 'nullable|exists:bank_profiles,id',
            'reference_no'    => 'nullable|string|max:100',
            'payment_date'    => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        try {
            $deposit = $this->service->record(
                studentId:    $data['student_id'],
                amount:       $data['amount'],
                methodKey:    $data['payment_method_key'],
                paymentDate:  \Carbon\Carbon::parse($data['payment_date']),
                bankProfileId:$data['bank_profile_id'] ?? null,
                referenceNo:  $data['reference_no'] ?? null,
                notes:        $data['notes'] ?? null,
            );

            return redirect()->route('admin.finance.advance-deposits.show', $deposit)
                ->with('success', "Advance deposit of Rs. " . number_format($data['amount'], 2) . " recorded.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(AdvanceDeposit $advanceDeposit)
    {
        $advanceDeposit->load(['student', 'applications.invoice', 'journalEntry']);
        $unpaidInvoices = Invoice::forStudent($advanceDeposit->student_id)->unpaid()->get();
        return view('tenant.sms.admin.finance.advance_deposits.show', compact('advanceDeposit', 'unpaidInvoices'));
    }

    public function applyToInvoice(Request $request, AdvanceDeposit $advanceDeposit)
    {
        $data = $request->validate([
            'fee_invoice_id' => 'required|exists:fee_invoices_v2,id',
            'amount'         => 'required|numeric|min:0.01',
        ]);

        try {
            $this->service->applyToInvoice($advanceDeposit->id, $data['fee_invoice_id'], $data['amount']);
            return back()->with('success', "Rs. " . number_format($data['amount'], 2) . " applied to invoice.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function studentBalance(Request $request)
    {
        $studentId = $request->input('student_id');
        $balance = $this->service->getStudentBalance($studentId);
        return response()->json(['balance' => $balance]);
    }
}
