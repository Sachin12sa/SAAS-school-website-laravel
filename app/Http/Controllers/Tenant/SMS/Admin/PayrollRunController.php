<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeAccount;
use App\Models\StaffPayslip;
use App\Services\PayrollService;
use Illuminate\Http\Request;

class PayrollRunController extends Controller
{
    public function __construct(private PayrollService $service) {}

    public function index()
    {
        $periods = StaffPayslip::selectRaw('payroll_period, status, COUNT(*) as total, SUM(net_salary) as total_net')
            ->whereNotNull('payroll_period')
            ->groupBy('payroll_period', 'status')
            ->orderByDesc('payroll_period')
            ->get()
            ->groupBy('payroll_period');

        return view('tenant.sms.admin.payroll.runs.index', compact('periods'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'payroll_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
        ]);

        $period = $data['payroll_period'];

        if (! $this->service->isAttendanceLocked($period)) {
            return back()->with('error', 'Attendance must be locked for ' . $period . ' before generating payroll.');
        }

        $existing = StaffPayslip::where('payroll_period', $period)->exists();
        if ($existing) {
            return back()->with('error', 'Payroll for ' . $period . ' has already been generated.');
        }

        $this->service->generateMonthlyPayroll($period);

        return back()->with('success', 'Payroll generation for ' . $period . ' has been queued.');
    }

    public function show(string $period)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        $payslips = StaffPayslip::with('employee')
            ->where('payroll_period', $period)
            ->orderBy('employee_id')
            ->paginate(50);

        $summary = StaffPayslip::where('payroll_period', $period)
            ->selectRaw('SUM(basic_salary) as total_basic, SUM(total_earnings) as total_earnings,
                         SUM(total_deductions) as total_deductions, SUM(net_salary) as total_net,
                         SUM(income_tax) as total_tax, SUM(pf_amount) as total_pf,
                         SUM(ssf_amount) as total_ssf, COUNT(*) as employee_count')
            ->first();

        $isLocked     = $this->service->isAttendanceLocked($period);
        $accounts     = OfficeAccount::where('status', true)->get();
        $allGenerated = $payslips->every(fn ($p) => $p->status !== 'draft');

        return view('tenant.sms.admin.payroll.runs.show',
            compact('period', 'payslips', 'summary', 'isLocked', 'accounts', 'allGenerated'));
    }

    public function approve(Request $request, string $period)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        StaffPayslip::where('payroll_period', $period)
            ->where('status', 'draft')
            ->update(['status' => 'generated']);

        return back()->with('success', 'All payslips for ' . $period . ' have been approved.');
    }

    public function postToLedger(Request $request, string $period)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $period), 404);

        $data = $request->validate([
            'office_account_id' => 'required|exists:office_accounts,id',
        ]);

        $payslips = StaffPayslip::with('employee')
            ->where('payroll_period', $period)
            ->where('status', 'generated')
            ->get();

        if ($payslips->isEmpty()) {
            return back()->with('error', 'No approved payslips found for ' . $period . '.');
        }

        foreach ($payslips as $payslip) {
            $this->service->postPayrollToLedger($payslip, (int) $data['office_account_id']);
            $payslip->update(['status' => 'paid', 'payment_date' => now()->toDateString(), 'paid_by' => auth()->id()]);
        }

        return back()->with('success', 'Payroll for ' . $period . ' has been posted to the ledger.');
    }
}
