<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Helpers\NepaliCalendar;
use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\Finance\FiscalYear;
use App\Models\Finance\PaymentMethodMapping;
use App\Models\User;
use App\Services\Finance\ReportingService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportingService $reporting) {}

    /** Report hub. */
    public function index()
    {
        $sessions    = AcademicSessionModel::orderByDesc('start_date')->get();
        $fiscalYears = FiscalYear::orderByDesc('start_date')->get();
        return view('tenant.sms.admin.finance.reports.index', compact('sessions', 'fiscalYears'));
    }

    /** Revenue by class. */
    public function revenueByClass(Request $request)
    {
        $data = $this->reporting->revenueByClass(
            $request->input('fiscal_year_id'),
            $request->input('session_id'),
        );
        $sessions    = AcademicSessionModel::orderByDesc('start_date')->get();
        $fiscalYears = FiscalYear::orderByDesc('start_date')->get();
        return view('tenant.sms.admin.finance.reports.revenue_by_class', compact('data', 'sessions', 'fiscalYears'));
    }

    /** Revenue by fee category. */
    public function revenueByCategory(Request $request)
    {
        $data     = $this->reporting->revenueByCategory($request->input('session_id'));
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        return view('tenant.sms.admin.finance.reports.revenue_by_category', compact('data', 'sessions'));
    }

    /** Receipt ledger. */
    public function receiptLedger(Request $request)
    {
        $dateFrom  = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo    = $request->input('date_to',   now()->toDateString());
        $methodKey = $request->input('method');

        $payments = $this->reporting->receiptLedger($dateFrom, $dateTo, $methodKey);
        $methods  = PaymentMethodMapping::active()->ordered()->get();

        $bsFrom = NepaliCalendar::adToBs($dateFrom);
        $bsTo   = NepaliCalendar::adToBs($dateTo);

        return view('tenant.sms.admin.finance.reports.receipt_ledger',
            compact('payments', 'methods', 'dateFrom', 'dateTo', 'methodKey', 'bsFrom', 'bsTo')
        );
    }

    /** Student statement. */
    public function studentStatement(Request $request)
    {
        $studentId = $request->input('student_id');
        $data      = null;
        $student   = null;

        if ($studentId) {
            $student = User::find($studentId);
            $data    = $this->reporting->studentStatement(
                $studentId,
                $request->input('date_from'),
                $request->input('date_to'),
            );
        }

        return view('tenant.sms.admin.finance.reports.student_statement', compact('student', 'data', 'studentId'));
    }

    /** Trial balance. */
    public function trialBalance(Request $request)
    {
        $fiscalYearId = $request->input('fiscal_year_id');
        $data         = $this->reporting->trialBalance($fiscalYearId);
        $fiscalYears  = FiscalYear::orderByDesc('start_date')->get();

        $totalDebits  = $data->sum('total_debit');
        $totalCredits = $data->sum('total_credit');

        return view('tenant.sms.admin.finance.reports.trial_balance',
            compact('data', 'fiscalYears', 'fiscalYearId', 'totalDebits', 'totalCredits')
        );
    }

    /** Balance Sheet (from the General Ledger). */
    public function balanceSheet(Request $request)
    {
        $bs = $this->reporting->balanceSheet();
        return view('tenant.sms.admin.finance.reports.balance_sheet', compact('bs'));
    }

    /** Day book. */
    public function dayBook(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $data = $this->reporting->dayBook($date);
        return view('tenant.sms.admin.finance.reports.day_book', compact('data', 'date'));
    }

    /** Outstanding summary. */
    public function outstanding(Request $request)
    {
        $asOfDate = $request->input('as_of_date', now()->toDateString());
        $data     = $this->reporting->outstandingSummary($asOfDate);
        $bsDate   = NepaliCalendar::adToBs($asOfDate);
        return view('tenant.sms.admin.finance.reports.outstanding', compact('data', 'asOfDate', 'bsDate'));
    }

    /** Collection efficiency. */
    public function collectionEfficiency(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfYear()->toDateString());
        $dateTo   = $request->input('date_to',   now()->toDateString());
        $data     = $this->reporting->collectionEfficiency($dateFrom, $dateTo);
        return view('tenant.sms.admin.finance.reports.collection_efficiency',
            compact('data', 'dateFrom', 'dateTo')
        );
    }
}
