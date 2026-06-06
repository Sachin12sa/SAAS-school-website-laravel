<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\PayrollAdjustment;
use App\Models\StaffAdvanceSalary;
use App\Models\StaffPayslip;
use App\Models\StaffSalaryAssignment;
use App\Models\TeacherWorkloadAdjustment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffPayslipController extends Controller
{
    public function index(Request $request)
    {
        $payslips = StaffPayslip::with(['employee.department', 'employee.designation'])
            ->when($request->employee_id, fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->salary_year, fn ($q) => $q->where('salary_year', $request->salary_year))
            ->when($request->salary_month, fn ($q) => $q->where('salary_month', $request->salary_month))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->department_id, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->department_id)))
            ->orderByDesc('salary_year')
            ->orderByDesc('salary_month')
            ->orderByDesc('id')
            ->paginate(20);

        $employees = $this->employeeQuery()->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $filteredTotal = StaffPayslip::when($request->employee_id, fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->salary_year, fn ($q) => $q->where('salary_year', $request->salary_year))
            ->when($request->salary_month, fn ($q) => $q->where('salary_month', $request->salary_month))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->department_id, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->department_id)))
            ->sum('net_salary');

        $summary = [
            'paid' => StaffPayslip::where('status', 'paid')->sum('net_salary'),
            'pending' => StaffPayslip::whereIn('status', ['draft', 'generated'])->sum('net_salary'),
            'filtered_total' => $filteredTotal,
        ];

        return view('tenant.sms.admin.staff_payslips.index', compact('payslips', 'employees', 'departments', 'summary'));
    }

    public function create(Request $request)
    {
        $employees = $this->employeeQuery()
            ->with(['department', 'designation', 'salaryAssignment.template.items'])
            ->orderBy('name')
            ->get();
        $selectedEmployee = $request->employee_id ? $employees->firstWhere('id', (int) $request->employee_id) : null;
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();
        $salaryYear = (int) ($request->salary_year ?: now()->year);
        $salaryMonth = (int) ($request->salary_month ?: now()->month);
        $period = $this->periodDates($salaryYear, $salaryMonth);
        $payslip = new StaffPayslip([
            'payslip_no' => StaffPayslip::nextPayslipNo(),
            'employee_id' => $request->employee_id,
            'salary_year' => $salaryYear,
            'salary_month' => $salaryMonth,
            'salary_from' => $period['from'],
            'salary_to' => $period['to'],
            'status' => 'generated',
        ]);
        $employeePayrollData = $this->employeePayrollPayload($employees, $salaryYear, $salaryMonth);
        $selectedAdvance = $selectedEmployee
            ? StaffAdvanceSalary::where('employee_id', $selectedEmployee->id)
                ->where('deduct_year', $salaryYear)
                ->where('deduct_month', $salaryMonth)
                ->whereIn('status', ['approved', 'paid'])
                ->sum('amount')
            : 0;

        if ($selectedEmployee?->salaryAssignment?->template) {
            $template = $selectedEmployee->salaryAssignment->template;
            $payslip->basic_salary = $template->basic_salary;
        }

        $workloadItems = $selectedEmployee
            ? $this->workloadPayrollItems($selectedEmployee->id, $period['from'], $period['to'])
            : ['earnings' => [], 'deductions' => []];

        return view('tenant.sms.admin.staff_payslips.create', compact('payslip', 'employees', 'selectedEmployee', 'departments', 'designations', 'employeePayrollData', 'selectedAdvance', 'workloadItems'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $payslip = DB::transaction(function () use ($data, $request) {
            $totals = $this->calculateTotals($data);
            $period = $this->periodDates((int) $data['salary_year'], (int) $data['salary_month']);
            $assignment = StaffSalaryAssignment::where('employee_id', $data['employee_id'])->first();

            $payslip = StaffPayslip::create([
                'employee_id' => $data['employee_id'],
                'staff_salary_template_id' => $assignment?->staff_salary_template_id,
                'payslip_no' => $data['payslip_no'] ?: StaffPayslip::nextPayslipNo(),
                'salary_year' => $data['salary_year'],
                'salary_month' => $data['salary_month'],
                'salary_from' => $data['salary_from'] ?: $period['from'],
                'salary_to' => $data['salary_to'] ?: $period['to'],
                'payment_date' => $data['payment_date'] ?: null,
                'basic_salary' => $totals['basic_salary'],
                'overtime_hours' => 0,
                'overtime_amount' => 0,
                'total_earnings' => $totals['total_earnings'],
                'total_deductions' => $totals['total_deductions'],
                'advance_deduction' => 0,
                'net_salary' => $totals['net_salary'],
                'payment_method' => $data['payment_method'] ?? null,
                'transaction_id' => $data['transaction_id'] ?? null,
                'status' => $data['status'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => auth()->id(),
                'paid_by' => $data['status'] === 'paid' ? auth()->id() : null,
                'paid_at' => $data['status'] === 'paid' ? now() : null,
            ]);

            $this->syncItems($payslip, $data);
            $this->markPayrollAdjustmentsProcessed($payslip, $data);

            return $payslip;
        });

        return redirect()->route('admin.staff-payslips.show', $payslip->id)
            ->with('success', 'Staff payslip generated successfully.');
    }

    public function show(StaffPayslip $staffPayslip)
    {
        $staffPayslip->load(['employee.department', 'employee.designation', 'earnings', 'deductions']);

        // Cash/bank accounts for the Mark-Paid form (so the office cash book auto-decrements).
        $officeAccounts = \App\Models\OfficeAccount::where('status', true)
            ->orderBy('account_name')->get(['id', 'account_name', 'current_balance']);

        return view('tenant.sms.admin.staff_payslips.show', [
            'payslip'        => $staffPayslip,
            'officeAccounts' => $officeAccounts,
        ]);
    }

    public function edit(StaffPayslip $staffPayslip)
    {
        abort_if($staffPayslip->status === 'paid', 403, 'Paid payslips cannot be edited.');

        $staffPayslip->load(['earnings', 'deductions']);
        $employees = $this->employeeQuery()->with(['department', 'designation'])->orderBy('name')->get();
        $selectedEmployee = $staffPayslip->employee;
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        return view('tenant.sms.admin.staff_payslips.edit', compact('staffPayslip', 'employees', 'selectedEmployee', 'departments', 'designations'));
    }

    public function update(Request $request, StaffPayslip $staffPayslip)
    {
        abort_if($staffPayslip->status === 'paid', 403, 'Paid payslips cannot be edited.');

        $data = $this->validated($request, $staffPayslip);

        DB::transaction(function () use ($data, $staffPayslip) {
            $totals = $this->calculateTotals($data);
            $period = $this->periodDates((int) $data['salary_year'], (int) $data['salary_month']);
            $assignment = StaffSalaryAssignment::where('employee_id', $data['employee_id'])->first();

            $staffPayslip->update([
                'employee_id' => $data['employee_id'],
                'staff_salary_template_id' => $assignment?->staff_salary_template_id,
                'payslip_no' => $data['payslip_no'],
                'salary_year' => $data['salary_year'],
                'salary_month' => $data['salary_month'],
                'salary_from' => $data['salary_from'] ?: $period['from'],
                'salary_to' => $data['salary_to'] ?: $period['to'],
                'payment_date' => $data['payment_date'] ?: null,
                'basic_salary' => $totals['basic_salary'],
                'overtime_hours' => $staffPayslip->overtime_hours ?? 0,
                'overtime_amount' => $staffPayslip->overtime_amount ?? 0,
                'total_earnings' => $totals['total_earnings'],
                'total_deductions' => $totals['total_deductions'],
                'advance_deduction' => $staffPayslip->advance_deduction ?? 0,
                'net_salary' => $totals['net_salary'],
                'payment_method' => $data['payment_method'] ?? null,
                'transaction_id' => $data['transaction_id'] ?? null,
                'status' => $data['status'],
                'remarks' => $data['remarks'] ?? null,
                'paid_by' => $data['status'] === 'paid' ? auth()->id() : null,
                'paid_at' => $data['status'] === 'paid' ? now() : null,
            ]);

            $this->syncItems($staffPayslip, $data);
            $this->markPayrollAdjustmentsProcessed($staffPayslip, $data);
        });

        return redirect()->route('admin.staff-payslips.show', $staffPayslip->id)
            ->with('success', 'Staff payslip updated successfully.');
    }

    public function markPaid(Request $request, StaffPayslip $staffPayslip)
    {
        if ($staffPayslip->status === 'paid') {
            return back()->with('error', 'This payslip is already paid.');
        }

        $data = $request->validate([
            'payment_date'      => 'nullable|date',
            'payment_method'    => 'nullable|string|max:100',
            'transaction_id'    => 'nullable|string|max:100',
            'office_account_id' => 'nullable|exists:office_accounts,id',
        ]);

        $staffPayslip->update([
            'status'         => 'paid',
            'payment_date'   => $data['payment_date'] ?: now()->toDateString(),
            'payment_method' => $data['payment_method'] ?? null,
            'transaction_id' => $data['transaction_id'] ?? null,
            'paid_by'        => auth()->id(),
            'paid_at'        => now(),
        ]);

        // ── Post to the General Ledger (parity with payroll-run posting) ──────
        // If a cash/bank account is chosen, also write the office cash-book entry
        // and decrement its balance; otherwise post the GL journal entry only.
        $fresh = $staffPayslip->fresh();
        if (!empty($data['office_account_id'])) {
            app(\App\Services\PayrollService::class)
                ->postPayrollToLedger($fresh, (int) $data['office_account_id']);
        } else {
            app(\App\Services\Finance\LedgerPostingService::class)
                ->postSalaryPayment($fresh);
        }

        return back()->with('success', 'Payslip marked as paid and posted to the General Ledger.');
    }

    public function destroy(StaffPayslip $staffPayslip)
    {
        abort_if($staffPayslip->status === 'paid', 403, 'Paid payslips cannot be deleted.');

        $staffPayslip->delete();

        return redirect()->route('admin.staff-payslips.index')->with('success', 'Payslip deleted.');
    }

    private function employeeQuery()
    {
        return User::whereIn('user_type', [1, 2])->where('is_delete', 0);
    }

    private function employeePayrollPayload($employees, int $salaryYear, int $salaryMonth): array
    {
        $period = $this->periodDates($salaryYear, $salaryMonth);

        return $employees->mapWithKeys(function ($employee) use ($period) {
            $template = $employee->salaryAssignment?->template;
            $workloadItems = $this->workloadPayrollItems($employee->id, $period['from'], $period['to']);

            return [$employee->id => [
                'template_id' => $template?->id,
                'template_name' => $template?->name,
                'basic_salary' => (float) ($template?->basic_salary ?? 0),
                'earnings' => $template
                    ? $template->items->where('type', 'allowance')->values()->map(fn ($item) => [
                        'title' => $item->title,
                        'amount' => (float) $item->amount,
                    ])->values()->merge($workloadItems['earnings'])->all()
                    : $workloadItems['earnings'],
                'deductions' => $template
                    ? $template->items->where('type', 'deduction')->values()->map(fn ($item) => [
                        'title' => $item->title,
                        'amount' => (float) $item->amount,
                    ])->values()->merge($workloadItems['deductions'])->all()
                    : $workloadItems['deductions'],
            ]];
        })->all();
    }

    private function workloadPayrollItems(int $employeeId, string $from, string $to): array
    {
        if (! tenant()?->hasFeature('workload_payroll')) {
            return ['earnings' => [], 'deductions' => []];
        }

        $payrollAdjustments = PayrollAdjustment::where('staff_id', $employeeId)
            ->where('status', 'pending')
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('period_start', [$from, $to])
                    ->orWhereBetween('period_end', [$from, $to])
                    ->orWhere(function ($inside) use ($from, $to) {
                        $inside->where('period_start', '<=', $from)->where('period_end', '>=', $to);
                    });
            })
            ->get();

        if ($payrollAdjustments->isNotEmpty()) {
            return [
                'earnings' => $payrollAdjustments->where('type', 'earning')->map(fn ($row) => [
                    'title' => $row->title,
                    'amount' => (float) $row->amount,
                ])->values()->all(),
                'deductions' => $payrollAdjustments->where('type', 'deduction')->map(fn ($row) => [
                    'title' => $row->title,
                    'amount' => (float) $row->amount,
                ])->values()->all(),
            ];
        }

        $adjustments = TeacherWorkloadAdjustment::where('teacher_id', $employeeId)
            ->whereBetween('work_date', [$from, $to])
            ->get();

        $extra = (float) $adjustments
            ->whereIn('type', ['substitute_extra', 'manual_adjustment'])
            ->sum('amount');
        $deduction = (float) $adjustments
            ->where('type', 'leave_deduction')
            ->sum('amount');

        return [
            'earnings' => $extra > 0 ? [['title' => 'Timetable Extra Classes', 'amount' => $extra]] : [],
            'deductions' => $deduction > 0 ? [['title' => 'Timetable Leave Deduction', 'amount' => $deduction]] : [],
        ];
    }

    private function validated(Request $request, ?StaffPayslip $payslip = null): array
    {
        $tenantId = tenant('id');

        $data = $request->validate([
            'employee_id' => ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)->where('is_delete', 0)],
            'payslip_no' => [
                'required', 'string', 'max:50',
                Rule::unique('staff_payslips', 'payslip_no')->where('tenant_id', $tenantId)->ignore($payslip?->id),
            ],
            'salary_year' => 'required|integer|min:2000|max:2100',
            'salary_month' => 'required|integer|min:1|max:12',
            'salary_from' => 'nullable|date',
            'salary_to' => 'nullable|date|after_or_equal:salary_from',
            'basic_salary' => 'required|numeric|min:0|max:999999999',
            'payment_date' => 'nullable|date',
            'payment_method' => 'nullable|string|max:100',
            'transaction_id' => 'nullable|string|max:100',
            'status' => 'required|in:draft,generated,paid,cancelled',
            'remarks' => 'nullable|string|max:2000',
            'earnings' => 'nullable|array',
            'earnings.*.title' => 'nullable|string|max:150',
            'earnings.*.amount' => 'nullable|numeric|min:0|max:999999999',
            'deductions' => 'nullable|array',
            'deductions.*.title' => 'nullable|string|max:150',
            'deductions.*.amount' => 'nullable|numeric|min:0|max:999999999',
        ]);

        $duplicate = StaffPayslip::where('employee_id', $data['employee_id'])
            ->where('salary_year', $data['salary_year'])
            ->where('salary_month', $data['salary_month'])
            ->when($payslip, fn ($q) => $q->whereKeyNot($payslip->id))
            ->exists();

        if ($duplicate) {
            back()->withInput()->withErrors([
                'salary_month' => 'A payslip already exists for this employee and salary month.',
            ])->throwResponse();
        }

        return $data;
    }

    private function calculateTotals(array $data): array
    {
        $basic = (float) $data['basic_salary'];
        $extraEarnings = collect($data['earnings'] ?? [])->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        $deductions = collect($data['deductions'] ?? [])->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        $earnings = $basic + $extraEarnings;

        return [
            'basic_salary' => $basic,
            'total_earnings' => $earnings,
            'total_deductions' => $deductions,
            'net_salary' => max($earnings - $deductions, 0),
        ];
    }

    private function syncItems(StaffPayslip $payslip, array $data): void
    {
        $payslip->items()->delete();
        $rows = [];

        foreach (['earning' => $data['earnings'] ?? [], 'deduction' => $data['deductions'] ?? []] as $type => $items) {
            foreach ($items as $index => $item) {
                if (blank($item['title'] ?? null) && (float) ($item['amount'] ?? 0) <= 0) {
                    continue;
                }

                $rows[] = [
                    'tenant_id' => tenant('id'),
                    'staff_payslip_id' => $payslip->id,
                    'type' => $type,
                    'title' => filled($item['title'] ?? null) ? $item['title'] : ucfirst($type),
                    'amount' => (float) ($item['amount'] ?? 0),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($rows) {
            DB::table('staff_payslip_items')->insert($rows);
        }
    }

    private function markPayrollAdjustmentsProcessed(StaffPayslip $payslip, array $data): void
    {
        PayrollAdjustment::where('staff_id', $data['employee_id'])
            ->where('status', 'pending')
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($data) {
                $from = $data['salary_from'] ?: Carbon::createFromDate((int) $data['salary_year'], (int) $data['salary_month'], 1)->startOfMonth()->toDateString();
                $to = $data['salary_to'] ?: Carbon::createFromDate((int) $data['salary_year'], (int) $data['salary_month'], 1)->endOfMonth()->toDateString();

                $query->whereBetween('period_start', [$from, $to])
                    ->orWhereBetween('period_end', [$from, $to])
                    ->orWhere(function ($inside) use ($from, $to) {
                        $inside->where('period_start', '<=', $from)->where('period_end', '>=', $to);
                    });
            })
            ->update([
                'status' => 'processed',
                'staff_payslip_id' => $payslip->id,
            ]);
    }

    private function periodDates(int $year, int $month): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();

        return [
            'from' => $start->toDateString(),
            'to' => $start->copy()->endOfMonth()->toDateString(),
        ];
    }
}
