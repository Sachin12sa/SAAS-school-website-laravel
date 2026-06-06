<?php

namespace App\Services;

use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\PayrollAdjustment;
use App\Models\PayrollAttendanceLock;
use App\Models\StaffAdvanceSalary;
use App\Models\StaffLoan;
use App\Models\StaffLoanRepayment;
use App\Models\StaffPayslip;
use App\Models\StaffPayslipItem;
use App\Models\StaffSalaryAssignment;
use App\Models\StaffLeaveApplication;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function __construct(private PayrollTaxService $taxService) {}

    // ══════════════════════════════════════════════════════════════════
    // ATTENDANCE LOCK
    // ══════════════════════════════════════════════════════════════════

    public function lockAttendance(string $period, int $lockedBy, ?string $notes = null): PayrollAttendanceLock
    {
        return PayrollAttendanceLock::updateOrCreate(
            ['locked_month' => $period],
            [
                'locked_by' => $lockedBy,
                'locked_at' => now(),
                'notes'     => $notes,
                'status'    => 'locked',
            ]
        );
    }

    public function unlockAttendance(PayrollAttendanceLock $lock): void
    {
        $lock->update(['status' => 'unlocked']);
    }

    public function isAttendanceLocked(string $period): bool
    {
        return PayrollAttendanceLock::where('locked_month', $period)
            ->where('status', 'locked')
            ->exists();
    }

    // ══════════════════════════════════════════════════════════════════
    // ADJUSTMENTS
    // ══════════════════════════════════════════════════════════════════

    public function createAdjustment(array $data): PayrollAdjustment
    {
        [$year, $month] = explode('-', $data['payroll_period']);
        $from = Carbon::createFromDate((int) $year, (int) $month, 1)->startOfMonth()->toDateString();
        $to = Carbon::createFromDate((int) $year, (int) $month, 1)->endOfMonth()->toDateString();

        return PayrollAdjustment::create([
            'staff_id' => $data['employee_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'amount' => $data['amount'],
            'source' => $data['source'] ?? 'manual',
            'period_start' => $from,
            'period_end' => $to,
            'status' => 'pending',
            'approval_status' => 'pending',
            'remarks' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);
    }

    public function approveAdjustment(PayrollAdjustment $adj, int $approvedBy): void
    {
        $adj->update([
            'approval_status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);
    }

    /**
     * Auto-create deduction adjustments for absent days in a period that
     * don't have an approved leave application covering them.
     */
    public function syncAttendanceAdjustments(string $period): int
    {
        [$year, $month] = explode('-', $period);
        $created = 0;

        $employees = User::whereIn('user_type', [1, 2, 5, 6])
            ->where('status', 1)
            ->get();

        foreach ($employees as $employee) {
            $assignment = StaffSalaryAssignment::where('employee_id', $employee->id)
                ->where('status', true)
                ->with('template')
                ->first();

            if (! $assignment || ! $assignment->template) {
                continue;
            }

            $absentDates = TeacherAttendanceModel::where('teacher_id', $employee->id)
                ->whereYear('attendance_date', $year)
                ->whereMonth('attendance_date', $month)
                ->where('attendance_type', 2) // Absent
                ->pluck('attendance_date');

            foreach ($absentDates as $date) {
                // Skip if a leave application covers this date
                $onLeave = StaffLeaveApplication::where('employee_id', $employee->id)
                    ->where('status', 'accepted')
                    ->whereDate('start_date', '<=', $date)
                    ->whereDate('end_date', '>=', $date)
                    ->exists();

                if ($onLeave) {
                    continue;
                }

                // Skip if adjustment already exists for this date
                $exists = PayrollAdjustment::where('staff_id', $employee->id)
                    ->whereDate('period_start', $date)
                    ->where('source', 'leave')
                    ->where('title', 'like', 'Absence Deduction%')
                    ->exists();

                if ($exists) {
                    continue;
                }

                $dailyDeduction = round($assignment->template->basic_salary / 30, 2);

                PayrollAdjustment::create([
                    'staff_id' => $employee->id,
                    'type' => 'deduction',
                    'title' => 'Absence Deduction (' . $date->format('d M') . ')',
                    'amount' => $dailyDeduction,
                    'source' => 'leave',
                    'period_start' => $date->toDateString(),
                    'period_end' => $date->toDateString(),
                    'status' => 'pending',
                    'approval_status' => 'pending',
                    'created_by' => auth()->id(),
                ]);

                $created++;
            }
        }

        return $created;
    }

    /**
     * Auto-create draft festival bonus adjustments in Ashwin (9) or Kartik (10).
     * Bonus = 1 month Basic Salary per employee.
     */
    public function createFestivalBonus(string $period): int
    {
        [, $month] = explode('-', $period);

        if (! in_array((int) $month, [9, 10])) {
            return 0;
        }

        $created   = 0;
        $employees = User::whereIn('user_type', [1, 2, 5, 6])
            ->where('status', 1)
            ->get();

        foreach ($employees as $employee) {
            $already = PayrollAdjustment::where('staff_id', $employee->id)
                ->forPeriod($period)
                ->where('source', 'manual')
                ->where('title', 'Dashain Festival Bonus')
                ->exists();

            if ($already) {
                continue;
            }

            $assignment = StaffSalaryAssignment::where('employee_id', $employee->id)
                ->where('status', true)
                ->with('template')
                ->first();

            if (! $assignment || ! $assignment->template) {
                continue;
            }

            PayrollAdjustment::create([
                'staff_id' => $employee->id,
                'type' => 'earning',
                'title' => 'Dashain Festival Bonus',
                'amount' => $assignment->template->basic_salary,
                'source' => 'manual',
                'period_start' => Carbon::createFromDate((int) explode('-', $period)[0], (int) explode('-', $period)[1], 1)->startOfMonth()->toDateString(),
                'period_end' => Carbon::createFromDate((int) explode('-', $period)[0], (int) explode('-', $period)[1], 1)->endOfMonth()->toDateString(),
                'status' => 'pending',
                'approval_status' => 'pending',
                'created_by' => null,
            ]);

            $created++;
        }

        return $created;
    }

    // ══════════════════════════════════════════════════════════════════
    // MONTHLY GENERATION
    // ══════════════════════════════════════════════════════════════════

    /**
     * Dispatch individual payslip generation jobs for all active employees.
     */
    public function generateMonthlyPayroll(string $period): void
    {
        $employees = User::whereIn('user_type', [1, 2, 5, 6])
            ->where('status', 1)
            ->get();

        foreach ($employees as $employee) {
            // Audit Q1 FIX: pass tenant_id so queue worker can initialize tenancy
            dispatch(new \App\Jobs\GenerateEmployeePayslip($employee->id, $period, tenant('id') ?? ''));
        }
    }

    /**
     * Synchronously generate a payslip snapshot for one employee in a period.
     * Idempotent — returns existing payslip if already generated.
     */
    public function generateForEmployee(int $employeeId, string $period): StaffPayslip
    {
        $existing = StaffPayslip::where('employee_id', $employeeId)
            ->where('payroll_period', $period)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($employeeId, $period) {
            [$year, $month] = explode('-', $period);

            $employee   = User::findOrFail($employeeId);
            $assignment = StaffSalaryAssignment::where('employee_id', $employeeId)
                ->where('status', true)
                ->with(['template.items'])
                ->firstOrFail();

            $template       = $assignment->template;
            $basicSalary    = (float) $template->basic_salary;
            $monthlyGross   = $basicSalary + (float) $template->total_allowances;

            // Attendance summary
            $attendance = $this->getAttendanceSummary($employeeId, $period);

            // Absence deduction
            $absenceDeduction = $attendance['absent_days'] > 0
                ? round(($basicSalary / 30) * $attendance['absent_days'], 2)
                : 0.0;

            // Approved adjustments
            $adjustments = PayrollAdjustment::where('staff_id', $employeeId)
                ->forPeriod($period)
                ->where('status', 'pending')
                ->where('approval_status', 'approved')
                ->get();

            $adjustmentEarnings   = $adjustments->where('type', 'earning')->sum('amount');
            $adjustmentDeductions = $adjustments->where('type', 'deduction')->sum('amount');
            $festivalBonus        = $adjustments->where('title', 'Dashain Festival Bonus')->sum('amount');

            // Active loan EMI
            $activeLoans    = StaffLoan::where('employee_id', $employeeId)->active()->get();
            $loanDeduction  = 0.0;
            $loanRepayments = [];
            foreach ($activeLoans as $loan) {
                $emi            = min((float) $loan->emi_amount, (float) $loan->remaining_balance);
                $loanDeduction += $emi;
                $loanRepayments[] = ['loan' => $loan, 'emi' => $emi];
            }

            // Advance salary deduction
            $advanceDeduction = (float) StaffAdvanceSalary::where('employee_id', $employeeId)
                ->where('deduct_year', $year)
                ->where('deduct_month', $month)
                ->where('status', 'approved')
                ->sum('amount');

            // Tax calculation
            $fiscalYear = $this->getFiscalYear($period);
            $tax = $this->taxService->calculateTax($employee, $monthlyGross, $basicSalary, $fiscalYear);

            // Totals
            $statutoryDeductions = $tax['pf_amount'] + $tax['ssf_amount'] + $tax['cit_amount']
                + $tax['social_security_tax'] + $tax['income_tax'];

            $totalEarnings   = $monthlyGross + $adjustmentEarnings;
            $totalDeductions = (float) $template->total_deductions + $absenceDeduction
                + $adjustmentDeductions + $statutoryDeductions
                + $loanDeduction + $advanceDeduction;
            $netSalary = $totalEarnings - $totalDeductions;

            // Create the payslip snapshot
            $payslip = StaffPayslip::create([
                'employee_id'             => $employeeId,
                'payslip_no'              => StaffPayslip::nextPayslipNo(),
                'payroll_period'          => $period,
                'salary_year'             => (int) $year,
                'salary_month'            => (int) $month,
                'salary_from'             => Carbon::createFromDate($year, $month, 1)->startOfMonth(),
                'salary_to'               => Carbon::createFromDate($year, $month, 1)->endOfMonth(),
                'staff_salary_template_id' => $template->id,
                'basic_salary'            => $basicSalary,
                'total_earnings'          => $totalEarnings,
                'total_deductions'        => $totalDeductions,
                'advance_deduction'       => $advanceDeduction,
                'net_salary'              => $netSalary,
                'pf_amount'               => $tax['pf_amount'],
                'ssf_amount'              => $tax['ssf_amount'],
                'cit_amount'              => $tax['cit_amount'],
                'social_security_tax'     => $tax['social_security_tax'],
                'income_tax'              => $tax['income_tax'],
                'festival_bonus'          => $festivalBonus,
                'loan_deduction'          => $loanDeduction,
                'attendance_deduction'    => $absenceDeduction,
                'working_days'            => $attendance['working_days'],
                'present_days'            => $attendance['present_days'],
                'leave_days'              => $attendance['leave_days'],
                'absent_days'             => $attendance['absent_days'],
                'status'                  => 'draft',
                'created_by'              => auth()->id(),
            ]);

            // Copy template line items as snapshot
            foreach ($template->items as $item) {
                StaffPayslipItem::create([
                    'tenant_id'      => $payslip->tenant_id,
                    'staff_payslip_id' => $payslip->id,
                    'type'           => $item->type === 'allowance' ? 'earning' : 'deduction',
                    'title'          => $item->title,
                    'amount'         => $item->amount,
                    'sort_order'     => $item->sort_order,
                ]);
            }

            // Approved adjustment line items
            foreach ($adjustments as $adj) {
                StaffPayslipItem::create([
                    'tenant_id'        => $payslip->tenant_id,
                    'staff_payslip_id' => $payslip->id,
                    'type'             => $adj->type,
                    'title'            => $adj->title,
                    'amount'           => $adj->amount,
                    'sort_order'       => 99,
                ]);
            }

            // Statutory deduction line items
            $this->addStatutoryItems($payslip, $tax);

            // Record loan repayments
            foreach ($loanRepayments as $lr) {
                $newBalance = $lr['loan']->remaining_balance - $lr['emi'];
                StaffLoanRepayment::create([
                    'staff_loan_id'          => $lr['loan']->id,
                    'employee_id'            => $employeeId,
                    'payroll_period'         => $period,
                    'deduction_amount'       => $lr['emi'],
                    'remaining_balance_after' => max(0, $newBalance),
                    'staff_payslip_id'       => $payslip->id,
                ]);
                $lr['loan']->update([
                    'remaining_balance' => max(0, $newBalance),
                    'total_paid'        => $lr['loan']->total_paid + $lr['emi'],
                ]);
                $this->closeLoanIfPaid($lr['loan']->fresh());
            }

            PayrollAdjustment::whereIn('id', $adjustments->pluck('id'))
                ->update(['status' => 'processed', 'staff_payslip_id' => $payslip->id]);

            return $payslip;
        });
    }

    // ══════════════════════════════════════════════════════════════════
    // LOAN MANAGEMENT
    // ══════════════════════════════════════════════════════════════════

    public function createLoan(array $data): StaffLoan
    {
        return StaffLoan::create([
            'employee_id'       => $data['employee_id'],
            'loan_amount'       => $data['loan_amount'],
            'interest_rate'     => $data['interest_rate'] ?? 0,
            'total_amount'      => $data['total_amount'],
            'emi_amount'        => $data['emi_amount'],
            'disbursed_date'    => $data['disbursed_date'],
            'purpose'           => $data['purpose'] ?? null,
            'remaining_balance' => $data['total_amount'],
            'total_paid'        => 0,
            'status'            => 'active',
            'created_by'        => auth()->id(),
        ]);
    }

    public function closeLoanIfPaid(StaffLoan $loan): void
    {
        if ($loan->isFullyPaid()) {
            $loan->update(['status' => 'closed']);
        }
    }

    // ══════════════════════════════════════════════════════════════════
    // ACCOUNTING LINK
    // ══════════════════════════════════════════════════════════════════

    /**
     * Post an approved payslip to the office ledger.
     * DR Salary Expense | CR Cash/Bank + CR Liability heads
     */
    public function postPayrollToLedger(StaffPayslip $payslip, int $accountId, ?int $salaryExpenseHeadId = null): void
    {
        DB::transaction(function () use ($payslip, $accountId, $salaryExpenseHeadId) {
            $account = OfficeAccount::findOrFail($accountId);
            $date    = $payslip->payment_date ?? now()->toDateString();
            $ref     = 'PAY-' . $payslip->payslip_no;

            // Debit: Salary Expense
            $this->recordTransaction($account, $salaryExpenseHeadId, 'debit',
                $payslip->net_salary + $payslip->total_deductions,
                "Salary Expense — {$payslip->employee->name} ({$payslip->payroll_period})",
                $ref, $date);

            // Credit: Net salary (cash/bank outflow)
            $this->recordTransaction($account, $salaryExpenseHeadId, 'credit',
                $payslip->net_salary,
                "Net Salary Paid — {$payslip->employee->name}",
                $ref, $date);

            // Credit: PF/SSF Payable
            $statutory = $payslip->pf_amount + $payslip->ssf_amount;
            if ($statutory > 0) {
                $this->recordTransaction($account, null, 'credit', $statutory,
                    "PF/SSF Payable — {$payslip->employee->name}", $ref, $date);
            }

            // Credit: Tax Payable (income tax + SST)
            $taxTotal = $payslip->income_tax + $payslip->social_security_tax;
            if ($taxTotal > 0) {
                $this->recordTransaction($account, null, 'credit', $taxTotal,
                    "Tax Payable — {$payslip->employee->name}", $ref, $date);
            }

            // Credit: CIT Payable
            if ($payslip->cit_amount > 0) {
                $this->recordTransaction($account, null, 'credit', $payslip->cit_amount,
                    "CIT Payable — {$payslip->employee->name}", $ref, $date);
            }

            // Refresh account balance
            $account->decrement('current_balance', $payslip->net_salary);
        });

        // Phase 2: post a balanced double-entry to the General Ledger.
        // DR Salaries (gross) / CR Statutory Payable / CR Cash (net). Idempotent.
        app(\App\Services\Finance\LedgerPostingService::class)
            ->postSalaryPayment($payslip->fresh(), OfficeAccount::find($accountId)?->chart_account_id);
    }

    // ══════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════

    public function getAttendanceSummary(int $employeeId, string $period): array
    {
        [$year, $month] = explode('-', $period);
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $records = TeacherAttendanceModel::where('teacher_id', $employeeId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get();

        $present  = $records->whereIn('attendance_type', [1, 3])->count(); // Present + Late
        $halfDay  = $records->where('attendance_type', 4)->count();
        $absent   = $records->where('attendance_type', 2)->count();

        $leaveCount = StaffLeaveApplication::where('employee_id', $employeeId)
            ->where('status', 'accepted')
            ->where(function ($q) use ($year, $month) {
                $q->whereYear('start_date', $year)->whereMonth('start_date', $month);
            })
            ->sum('days');

        return [
            'working_days' => $daysInMonth,
            'present_days' => $present + (int) round($halfDay * 0.5),
            'leave_days'   => (int) $leaveCount,
            'absent_days'  => $absent,
        ];
    }

    private function getFiscalYear(string $period): string
    {
        // Nepal fiscal year: Shrawan (mid-July) to Ashad (mid-July)
        // Approximate using Gregorian month: Apr-Dec → FY starts same year
        [$year, $month] = explode('-', $period);
        $nepaliStartYear = (int) $year - 57; // rough AD→BS conversion
        if ((int) $month >= 7) {
            return $nepaliStartYear . '-' . ($nepaliStartYear + 1 - 2000);
        }
        return ($nepaliStartYear - 1) . '-' . ($nepaliStartYear - 2000);
    }

    private function addStatutoryItems(StaffPayslip $payslip, array $tax): void
    {
        $items = [];

        if ($tax['social_security_tax'] > 0) {
            $items[] = ['title' => 'Social Security Tax (1%)', 'amount' => $tax['social_security_tax']];
        }
        if ($tax['pf_amount'] > 0) {
            $items[] = ['title' => 'Provident Fund (PF)', 'amount' => $tax['pf_amount']];
        }
        if ($tax['ssf_amount'] > 0) {
            $items[] = ['title' => 'Social Security Fund (SSF 11%)', 'amount' => $tax['ssf_amount']];
        }
        if ($tax['cit_amount'] > 0) {
            $items[] = ['title' => 'Citizen Investment Trust (CIT)', 'amount' => $tax['cit_amount']];
        }
        if ($tax['income_tax'] > 0) {
            $items[] = ['title' => 'Income Tax', 'amount' => $tax['income_tax']];
        }

        foreach ($items as $i => $item) {
            StaffPayslipItem::create([
                'tenant_id'        => $payslip->tenant_id,
                'staff_payslip_id' => $payslip->id,
                'type'             => 'deduction',
                'title'            => $item['title'],
                'amount'           => $item['amount'],
                'sort_order'       => 80 + $i,
            ]);
        }
    }

    private function recordTransaction(
        OfficeAccount $account,
        ?int $voucherHeadId,
        string $type,
        float $amount,
        string $description,
        string $ref,
        string $date
    ): void {
        OfficeTransaction::create([
            'office_account_id'     => $account->id,
            'office_voucher_head_id' => $voucherHeadId,
            'type'                  => $type,
            'ref_no'                => $ref,
            'description'           => $description,
            'amount'                => $amount,
            'debit'                 => $type === 'debit' ? $amount : 0,
            'credit'                => $type === 'credit' ? $amount : 0,
            'balance_after'         => 0, // recalculated on report
            'transaction_date'      => $date,
            'created_by'            => auth()->id(),
        ]);
    }
}
