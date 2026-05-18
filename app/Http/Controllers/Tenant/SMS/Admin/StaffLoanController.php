<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceApprovalRequest;
use App\Models\StaffLoan;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Http\Request;

class StaffLoanController extends Controller
{
    public function __construct(private PayrollService $service) {}

    public function index()
    {
        $loans = StaffLoan::with('employee')
            ->orderByDesc('id')
            ->paginate(20);

        $employees = User::whereIn('user_type', [1, 2, 5, 6])
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('tenant.sms.admin.payroll.loans.index', compact('loans', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id'    => 'required|exists:users,id',
            'loan_amount'    => 'required|numeric|min:1',
            'interest_rate'  => 'nullable|numeric|min:0|max:100',
            'emi_amount'     => 'required|numeric|min:1',
            'disbursed_date' => 'required|date',
            'purpose'        => 'nullable|string|max:500',
        ]);

        $totalAmount = $data['loan_amount'];
        if (! empty($data['interest_rate']) && $data['interest_rate'] > 0) {
            $totalAmount = round($data['loan_amount'] * (1 + $data['interest_rate'] / 100), 2);
        }
        $data['total_amount'] = $totalAmount;

        FinanceApprovalRequest::create([
            'request_type' => 'staff_loan',
            'title' => 'Staff loan request',
            'amount' => $data['loan_amount'],
            'requested_by' => auth()->id(),
            'metadata' => [
                'employee_id' => $data['employee_id'],
                'loan_amount' => $data['loan_amount'],
                'interest_rate' => $data['interest_rate'] ?? 0,
                'total_amount' => $data['total_amount'],
                'emi_amount' => $data['emi_amount'],
                'disbursed_date' => $data['disbursed_date'],
                'purpose' => $data['purpose'] ?? null,
                'remaining_balance' => $data['total_amount'],
                'total_paid' => 0,
                'status' => 'active',
                'created_by' => auth()->id(),
            ],
        ]);

        return back()->with('success', 'Loan request sent to Finance for approval.');
    }

    public function show(StaffLoan $staffLoan)
    {
        $staffLoan->load(['employee', 'repayments.payslip']);

        return view('tenant.sms.admin.payroll.loans.show', ['loan' => $staffLoan]);
    }

    public function update(Request $request, StaffLoan $staffLoan)
    {
        $data = $request->validate([
            'status' => 'required|in:active,paused,closed',
        ]);

        $staffLoan->update(['status' => $data['status']]);

        return back()->with('success', 'Loan status updated to ' . $data['status'] . '.');
    }

    public function destroy(StaffLoan $staffLoan)
    {
        if ($staffLoan->repayments()->exists()) {
            return back()->with('error', 'Cannot delete a loan with repayment history.');
        }

        $staffLoan->delete();

        return back()->with('success', 'Loan record deleted.');
    }
}
