<?php

namespace App\Services\Finance;

use App\Helpers\NepaliCalendar;
use App\Models\Finance\FiscalYear;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ReportingService — generates all financial reports.
 *
 * All methods return a structured array or Collection.
 * BS dates are computed at render time via NepaliCalendar::adToBs().
 */
class ReportingService
{
    // ── 1. Revenue by Class ──────────────────────────────────────────────────

    /**
     * Total invoiced, collected, discount, and outstanding broken down by class.
     */
    public function revenueByClass(?int $fiscalYearId = null, ?int $sessionId = null): Collection
    {
        $query = DB::table('fee_invoices_v2 as i')
            ->join('classes as c', 'c.id', '=', 'i.class_id')
            ->whereIn('i.status', ['published', 'partial', 'paid']);

        if (tenancy()->initialized) {
            $query->where('i.tenant_id', tenant('id'));
        }

        if ($fiscalYearId) {
            $query->where('i.fiscal_year_id', $fiscalYearId);
        }
        if ($sessionId) {
            $query->where('i.academic_session_id', $sessionId);
        }

        return $query
            ->groupBy('c.id', 'c.name')
            ->select([
                'c.id as class_id',
                'c.name as class_name',
                DB::raw('COUNT(i.id) as invoice_count'),
                DB::raw('COALESCE(SUM(i.net_amount), 0) as total_billed'),
                DB::raw('COALESCE(SUM(i.paid_amount), 0) as total_collected'),
                DB::raw('COALESCE(SUM(i.discount_total), 0) as total_discount'),
                DB::raw('COALESCE(SUM(i.balance), 0) as total_outstanding'),
            ])
            ->orderBy('c.id')
            ->get();
    }

    // ── 2. Revenue by Fee Category ────────────────────────────────────────────

    /**
     * Revenue broken down by fee type category.
     */
    public function revenueByCategory(?int $sessionId = null): Collection
    {
        $query = DB::table('fee_invoice_lines as l')
            ->join('fee_invoices_v2 as i', 'i.id', '=', 'l.fee_invoice_id')
            ->join('fee_types as ft', 'ft.id', '=', 'l.fee_type_id')
            ->whereIn('i.status', ['published', 'partial', 'paid'])
            ->whereNotNull('l.fee_type_id');

        if (tenancy()->initialized) {
            $query->where('i.tenant_id', tenant('id'));
        }
        if ($sessionId) {
            $query->where('i.academic_session_id', $sessionId);
        }

        return $query
            ->groupBy(DB::raw('COALESCE(ft.fee_category, "other")'))
            ->select([
                DB::raw('COALESCE(ft.fee_category, "other") as category'),
                DB::raw('COUNT(DISTINCT i.id) as invoice_count'),
                DB::raw('COALESCE(SUM(l.net_amount), 0) as total_billed'),
                DB::raw('COALESCE(SUM(l.discount_amount), 0) as total_discount'),
            ])
            ->orderByDesc('total_billed')
            ->get();
    }

    // ── 3. Receipt Ledger ─────────────────────────────────────────────────────

    /**
     * Chronological list of all payment receipts in a date range.
     */
    public function receiptLedger(
        string $dateFrom,
        string $dateTo,
        ?string $methodKey = null,
        int $perPage = 50,
    ): \Illuminate\Pagination\LengthAwarePaginator {
        $query = DB::table('fee_payments_v2 as p')
            ->join('fee_invoices_v2 as i', 'i.id', '=', 'p.fee_invoice_id')
            ->join('users as s', 's.id', '=', 'p.student_id')
            ->whereBetween('p.payment_date', [$dateFrom, $dateTo]);

        if (tenancy()->initialized) {
            $query->where('p.tenant_id', tenant('id'));
        }
        if ($methodKey) {
            $query->where('p.payment_method_key', $methodKey);
        }

        return $query
            ->select([
                'p.id', 'p.receipt_no', 'p.payment_date', 'p.amount',
                'p.payment_method_key', 'p.transaction_reference',
                'i.invoice_no', 's.name as student_name',
                's.admission_number',
            ])
            ->orderByDesc('p.payment_date')
            ->orderByDesc('p.id')
            ->paginate($perPage);
    }

    // ── 4. Student Statement ─────────────────────────────────────────────────

    /**
     * Complete financial statement for a single student.
     * Returns invoices, payments, credits, debits, and running balance.
     */
    public function studentStatement(int $studentId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $invoices = Invoice::forStudent($studentId)
            ->with(['lines.feeType', 'payments', 'paymentPeriod', 'academicSession'])
            ->when($dateFrom, fn ($q) => $q->where('published_at', '>=', $dateFrom))
            ->when($dateTo,   fn ($q) => $q->where('published_at', '<=', $dateTo))
            ->orderBy('published_at')
            ->get();

        $totalBilled      = $invoices->sum('net_amount');
        $totalPaid        = $invoices->sum('paid_amount');
        $totalOutstanding = $invoices->sum('balance');
        $totalDiscount    = $invoices->sum('discount_total');

        // Advance deposits
        $advanceBalance = DB::table('advance_deposits')
            ->where('student_id', $studentId)
            ->whereIn('status', ['held', 'partially_applied'])
            ->when(tenancy()->initialized, fn ($q) => $q->where('tenant_id', tenant('id')))
            ->sum('remaining_amount');

        // Credit/debit notes
        $creditNotes = DB::table('fee_credit_notes_v2')
            ->where('student_id', $studentId)
            ->where('status', 'applied')
            ->when(tenancy()->initialized, fn ($q) => $q->where('tenant_id', tenant('id')))
            ->sum('amount');

        $debitNotes = DB::table('fee_debit_notes')
            ->where('student_id', $studentId)
            ->where('status', 'applied')
            ->when(tenancy()->initialized, fn ($q) => $q->where('tenant_id', tenant('id')))
            ->sum('amount');

        return compact(
            'invoices', 'totalBilled', 'totalPaid', 'totalOutstanding',
            'totalDiscount', 'advanceBalance', 'creditNotes', 'debitNotes',
        );
    }

    // ── 5. Trial Balance ─────────────────────────────────────────────────────

    /**
     * Trial balance for a fiscal year (delegated to AccountingService).
     */
    public function trialBalance(?int $fiscalYearId = null): Collection
    {
        return app(AccountingService::class)->getTrialBalance($fiscalYearId);
    }

    // ── 5b. Balance Sheet (from the General Ledger) ───────────────────────────

    /**
     * Build a Balance Sheet from journal entry lines.
     * Assets = Liabilities + Equity (+ net surplus carried from revenue−expense).
     */
    public function balanceSheet(): array
    {
        $accounts = \App\Models\Finance\ChartOfAccount::query()
            ->leftJoin('journal_entry_lines as jel', 'jel.chart_account_id', '=', 'chart_of_accounts.id')
            ->selectRaw('chart_of_accounts.id, chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type,
                         COALESCE(SUM(jel.debit),0) as total_debit, COALESCE(SUM(jel.credit),0) as total_credit')
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type')
            ->get();

        $group = ['asset' => [], 'liability' => [], 'equity' => []];
        $totals = ['asset' => 0, 'liability' => 0, 'equity' => 0, 'revenue' => 0, 'expense' => 0];

        foreach ($accounts as $a) {
            $debit  = (float) $a->total_debit;
            $credit = (float) $a->total_credit;

            // Normal balance per account type
            $balance = in_array($a->type, ['asset', 'expense'])
                ? $debit - $credit
                : $credit - $debit;

            $totals[$a->type] = ($totals[$a->type] ?? 0) + $balance;

            if (in_array($a->type, ['asset', 'liability', 'equity']) && abs($balance) > 0.001) {
                $group[$a->type][] = ['code' => $a->code, 'name' => $a->name, 'balance' => round($balance, 2)];
            }
        }

        // Cash-basis net surplus (revenue − expense) flows into equity.
        $netSurplus = round($totals['revenue'] - $totals['expense'], 2);
        $group['equity'][] = ['code' => '—', 'name' => 'Current Period Surplus / (Deficit)', 'balance' => $netSurplus];
        $totals['equity'] += $netSurplus;

        return [
            'assets'            => $group['asset'],
            'liabilities'       => $group['liability'],
            'equity'            => $group['equity'],
            'total_assets'      => round($totals['asset'], 2),
            'total_liabilities' => round($totals['liability'], 2),
            'total_equity'      => round($totals['equity'], 2),
            'balanced'          => abs($totals['asset'] - ($totals['liability'] + $totals['equity'])) < 0.01,
        ];
    }

    // ── 6. Day Book ──────────────────────────────────────────────────────────

    /**
     * All financial transactions for a specific date (AD).
     */
    public function dayBook(string $date): array
    {
        $tenantFilter = tenancy()->initialized
            ? fn ($q) => $q->where('tenant_id', tenant('id'))
            : fn ($q) => $q;

        $payments = Payment::with(['invoice', 'student:id,name'])
            ->whereDate('payment_date', $date)
            ->tap($tenantFilter)
            ->get();

        $bsDate = NepaliCalendar::adToBs($date);

        return [
            'date_ad'        => $date,
            'date_bs'        => $bsDate['year'] > 0
                ? ($bsDate['year'] . ' ' . ($bsDate['month_name'] ?? '') . ' ' . $bsDate['day'])
                : null,
            'payments'       => $payments,
            'total_collected'=> $payments->sum('amount'),
            'by_method'      => $payments->groupBy('payment_method_key')
                ->map(fn ($g) => $g->sum('amount')),
        ];
    }

    // ── 7. Outstanding Summary ────────────────────────────────────────────────

    /**
     * Summary of all outstanding balances as of a given date.
     * Grouped by class.
     */
    public function outstandingSummary(?string $asOfDate = null): Collection
    {
        $asOfDate ??= now()->toDateString();

        $query = DB::table('fee_invoices_v2 as i')
            ->join('classes as c', 'c.id', '=', 'i.class_id')
            ->join('users as s', 's.id', '=', 'i.student_id')
            ->whereIn('i.status', ['published', 'partial'])
            ->where('i.balance', '>', 0)
            ->where('i.published_at', '<=', $asOfDate . ' 23:59:59');

        if (tenancy()->initialized) {
            $query->where('i.tenant_id', tenant('id'));
        }

        return $query
            ->groupBy('c.id', 'c.name')
            ->select([
                'c.id as class_id',
                'c.name as class_name',
                DB::raw('COUNT(DISTINCT s.id) as student_count'),
                DB::raw('COUNT(i.id) as invoice_count'),
                DB::raw('COALESCE(SUM(i.balance), 0) as total_outstanding'),
                DB::raw('SUM(CASE WHEN i.due_date < "' . $asOfDate . '" THEN i.balance ELSE 0 END) as overdue_amount'),
                DB::raw('SUM(CASE WHEN i.due_date < "' . $asOfDate . '" THEN 1 ELSE 0 END) as overdue_count'),
            ])
            ->orderByDesc('total_outstanding')
            ->get();
    }

    // ── 8. Collection Efficiency ─────────────────────────────────────────────

    /**
     * Month-by-month collection rate vs billed amount.
     */
    public function collectionEfficiency(string $dateFrom, string $dateTo): Collection
    {
        $query = DB::table('fee_invoices_v2 as i')
            ->whereIn('i.status', ['published', 'partial', 'paid'])
            ->where('i.published_at', '>=', $dateFrom . ' 00:00:00')
            ->where('i.published_at', '<=', $dateTo . ' 23:59:59');

        if (tenancy()->initialized) {
            $query->where('i.tenant_id', tenant('id'));
        }

        return $query
            ->groupBy(
                DB::raw('YEAR(i.published_at)'),
                DB::raw('MONTH(i.published_at)'),
                DB::raw('DATE_FORMAT(i.published_at, "%b %Y")')   // required by ONLY_FULL_GROUP_BY
            )
            ->select([
                DB::raw('YEAR(i.published_at) as year'),
                DB::raw('MONTH(i.published_at) as month'),
                DB::raw('DATE_FORMAT(i.published_at, "%b %Y") as period_label'),
                DB::raw('COALESCE(SUM(i.net_amount), 0) as total_billed'),
                DB::raw('COALESCE(SUM(i.paid_amount), 0) as total_collected'),
                DB::raw('COALESCE(SUM(i.balance), 0) as total_outstanding'),
                DB::raw('COUNT(i.id) as invoice_count'),
            ])
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function ($row) {
                $row->collection_rate = $row->total_billed > 0
                    ? round(($row->total_collected / $row->total_billed) * 100, 1)
                    : 0;
                return $row;
            });
    }
}
