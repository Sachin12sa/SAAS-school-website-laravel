<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\HostelFeeCollection;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\StaffPayslip;
use App\Models\StudentFee;
use App\Models\TransportFeeCollection;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceReportController extends Controller
{
    public function index(Request $request)
    {
        $from = Carbon::parse($request->date_from ?: now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($request->date_to ?: now()->endOfMonth()->toDateString())->endOfDay();

        $feeCollected = (float) FeePayment::whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $feeAssigned = (float) StudentFee::where('is_delete', 0)
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])
            ->sum('final_amount');
        $feePending = (float) StudentFee::where('is_delete', 0)
            ->whereIn('status', ['pending', 'partial'])
            ->selectRaw('COALESCE(SUM(final_amount - paid_amount), 0) as balance')
            ->value('balance');
        $feeOverdue = (float) StudentFee::where('is_delete', 0)
            ->whereIn('status', ['pending', 'partial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->selectRaw('COALESCE(SUM(final_amount - paid_amount), 0) as balance')
            ->value('balance');

        $payrollPaid = (float) StaffPayslip::where('status', 'paid')
            ->whereBetween('salary_from', [$from->toDateString(), $to->toDateString()])
            ->sum('net_salary');
        $payrollPending = (float) StaffPayslip::whereIn('status', ['draft', 'generated'])
            ->whereBetween('salary_from', [$from->toDateString(), $to->toDateString()])
            ->sum('net_salary');
        $payrollTotal = (float) StaffPayslip::whereNotIn('status', ['cancelled'])
            ->whereBetween('salary_from', [$from->toDateString(), $to->toDateString()])
            ->sum('net_salary');

        $officeIncome = (float) OfficeTransaction::where('type', 'deposit')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
        $officeExpense = (float) OfficeTransaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
        $officeBalance = (float) OfficeAccount::sum('current_balance');

        // ── Hostel fees ──────────────────────────────────────────────────────
        $hostelBilled = (float) HostelFeeCollection::whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $hostelCollected = (float) HostelFeeCollection::whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])->sum('paid_amount');
        $hostelPending = max(0, $hostelBilled - $hostelCollected);
        $hostelPaid = (float) HostelFeeCollection::where('status', 'paid')
            ->whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])->count();

        // ── Transport fees ───────────────────────────────────────────────────
        $transportBilled = (float) TransportFeeCollection::whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $transportCollected = (float) TransportFeeCollection::whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])->sum('paid_amount');
        $transportPending = max(0, $transportBilled - $transportCollected);

        $cashIn = $feeCollected + $officeIncome + $hostelCollected + $transportCollected;
        $cashOut = $payrollPaid + $officeExpense;
        $netCash = $cashIn - $cashOut;
        $collectionRate = $feeAssigned > 0 ? round(($feeCollected / $feeAssigned) * 100, 1) : 0;
        $payrollCoverage = $cashIn > 0 ? round(($payrollPaid / $cashIn) * 100, 1) : 0;

        // ── P&L ─────────────────────────────────────────────────────────────
        $totalIncome = $feeCollected + $officeIncome + $hostelCollected + $transportCollected;
        $totalExpense = $payrollPaid + $officeExpense;
        $grossProfit = $totalIncome - $totalExpense;
        $profitMargin = $totalIncome > 0 ? round(($grossProfit / $totalIncome) * 100, 1) : 0;

        $summary = compact(
            'feeCollected', 'feeAssigned', 'feePending', 'feeOverdue',
            'payrollPaid', 'payrollPending', 'payrollTotal',
            'officeIncome', 'officeExpense', 'officeBalance',
            'hostelBilled', 'hostelCollected', 'hostelPending',
            'transportBilled', 'transportCollected', 'transportPending',
            'cashIn', 'cashOut', 'netCash',
            'collectionRate', 'payrollCoverage',
            'totalIncome', 'totalExpense', 'grossProfit', 'profitMargin'
        );

        $trend = $this->monthlyTrend($to);
        $breakdowns = [
            'fee_methods' => $this->feeMethodBreakdown($from, $to),
            'payroll_status' => $this->payrollStatusBreakdown($from, $to),
            'office_heads' => $this->officeHeadBreakdown($from, $to),
        ];

        $recentFeePayments = FeePayment::with(['studentFee.student', 'studentFee.feeType'])
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->latest('payment_date')
            ->latest('id')
            ->take(10)
            ->get();
        $recentPayslips = StaffPayslip::with(['employee.department', 'employee.designation'])
            ->whereBetween('salary_from', [$from->toDateString(), $to->toDateString()])
            ->latest('salary_from')
            ->latest('id')
            ->take(10)
            ->get();
        $recentOfficeTransactions = OfficeTransaction::with(['account', 'voucherHead'])
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->latest('transaction_date')
            ->latest('id')
            ->take(10)
            ->get();

        return view('tenant.sms.admin.reports.finance', compact(
            'from',
            'to',
            'summary',
            'trend',
            'breakdowns',
            'recentFeePayments',
            'recentPayslips',
            'recentOfficeTransactions'
        ));
    }

    private function monthlyTrend(Carbon $to): array
    {
        $months = collect(range(5, 0))->map(fn ($offset) => $to->copy()->startOfMonth()->subMonths($offset));

        return $months->map(function (Carbon $month) {
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $fee = (float) FeePayment::whereBetween('payment_date', [$start, $end])->sum('amount');
            $officeIn = (float) OfficeTransaction::where('type', 'deposit')->whereBetween('transaction_date', [$start, $end])->sum('amount');
            $officeOut = (float) OfficeTransaction::where('type', 'expense')->whereBetween('transaction_date', [$start, $end])->sum('amount');
            $payroll = (float) StaffPayslip::where('status', 'paid')->whereBetween('salary_from', [$start, $end])->sum('net_salary');
            $hostelInc = (float) HostelFeeCollection::whereBetween('billing_month', [$start, $end])->sum('paid_amount');
            $transportInc = (float) TransportFeeCollection::whereBetween('billing_month', [$start, $end])->sum('paid_amount');

            $inflow = $fee + $officeIn + $hostelInc + $transportInc;
            $outflow = $payroll + $officeOut;

            return [
                'label' => $month->format('M Y'),
                'fee' => $fee,
                'office_income' => $officeIn,
                'hostel_income' => $hostelInc,
                'transport_income' => $transportInc,
                'payroll' => $payroll,
                'office_expense' => $officeOut,
                'inflow' => $inflow,
                'outflow' => $outflow,
                'net' => $inflow - $outflow,
            ];
        })->all();
    }

    private function feeMethodBreakdown(Carbon $from, Carbon $to): array
    {
        return FeePayment::selectRaw('COALESCE(payment_method, "Unknown") as label, COALESCE(SUM(amount), 0) as total')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['label' => ucfirst((string) $row->label), 'total' => (float) $row->total])
            ->all();
    }

    private function payrollStatusBreakdown(Carbon $from, Carbon $to): array
    {
        return StaffPayslip::selectRaw('status as label, COALESCE(SUM(net_salary), 0) as total')
            ->whereBetween('salary_from', [$from->toDateString(), $to->toDateString()])
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['label' => ucfirst((string) $row->label), 'total' => (float) $row->total])
            ->all();
    }

    private function officeHeadBreakdown(Carbon $from, Carbon $to): array
    {
        return OfficeTransaction::with('voucherHead')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->groupBy(fn ($transaction) => $transaction->voucherHead?->name ?? ucfirst($transaction->type))
            ->map(fn ($rows, $label) => ['label' => $label, 'total' => (float) $rows->sum('amount')])
            ->sortByDesc('total')
            ->values()
            ->take(8)
            ->all();
    }
}
