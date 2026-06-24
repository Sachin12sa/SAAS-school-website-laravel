<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\FinanceApprovalRequest;
use App\Models\StaffAdvanceSalary;
use App\Models\StaffAward;
use App\Models\StaffLeaveApplication;
use App\Models\StaffLeaveCategory;
use App\Models\StaffPayslip;
use App\Models\StaffSalaryAssignment;
use App\Models\StaffSalaryTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StaffPayrollController extends Controller
{
    /**
     * Payroll & HR Command Center — the hub mirroring the Office Accounting
     * command center. Headcount, this-month payroll, pending items, advances,
     * loans, leaves, and a 6-month payroll trend, all in one place.
     */
    public function commandCenter()
    {
        $monthStart = now()->startOfMonth();
        $monthEnd   = now()->endOfMonth();

        // Headcount
        $headcount = User::where('user_type', 2)->where('is_delete', 0)->count();
        $assigned  = StaffSalaryAssignment::distinct('employee_id')->count('employee_id');

        // Payroll this month
        $paidThisMonth = (float) StaffPayslip::where('status', 'paid')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('net_salary');
        $pendingPayslips = StaffPayslip::where('status', 'generated')->count();
        $pendingAmount   = (float) StaffPayslip::where('status', 'generated')->sum('net_salary');

        // Advances outstanding (approved/active but not yet fully deducted)
        $advancesOutstanding = (float) StaffAdvanceSalary::whereIn('status', ['approved', 'pending', 'active'])->sum('amount');
        $advancesCount       = StaffAdvanceSalary::whereIn('status', ['approved', 'pending', 'active'])->count();

        // Loans outstanding
        $loansOutstanding = class_exists(\App\Models\StaffLoan::class)
            ? (float) \App\Models\StaffLoan::where('status', '!=', 'closed')->sum('remaining_balance')
            : 0;

        // Leaves pending
        $leavesPending = StaffLeaveApplication::where('status', 'pending')->count();

        // 6-month payroll trend
        $trend = ['labels' => [], 'data' => []];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonthsNoOverflow($i);
            $trend['labels'][] = $m->format('M Y');
            $trend['data'][]   = (float) StaffPayslip::where('status', 'paid')
                ->whereYear('payment_date', $m->year)
                ->whereMonth('payment_date', $m->month)
                ->sum('net_salary');
        }

        // Contract expiry watch (fixed-term contracts only — open-ended ignored)
        $contractsExpiringSoon = \App\Models\StaffContract::where('status', 'active')
            ->whereNotNull('contract_end_date')
            ->whereBetween('contract_end_date', [now()->startOfDay(), now()->addDays(30)->endOfDay()])
            ->count();
        $contractsExpired = \App\Models\StaffContract::where('status', 'active')
            ->whereNotNull('contract_end_date')
            ->where('contract_end_date', '<', now()->startOfDay())
            ->count();
        $expiringList = \App\Models\StaffContract::with('staff:id,name')
            ->where('status', 'active')
            ->whereNotNull('contract_end_date')
            ->where('contract_end_date', '<=', now()->addDays(30)->endOfDay())
            ->orderBy('contract_end_date')
            ->limit(8)
            ->get();

        // Recent payslips
        $recent = StaffPayslip::with('employee:id,name')
            ->latest('created_at')->limit(8)->get();

        // Department-wise headcount
        $byDept = User::where('user_type', 2)->where('is_delete', 0)
            ->select('department_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('department_id')->with('department:id,name')->get();

        return view('tenant.sms.admin.payroll.command_center', compact(
            'headcount', 'assigned', 'paidThisMonth', 'pendingPayslips', 'pendingAmount',
            'advancesOutstanding', 'advancesCount', 'loansOutstanding', 'leavesPending',
            'trend', 'recent', 'byDept',
            'contractsExpiringSoon', 'contractsExpired', 'expiringList'
        ));
    }

    public function templates()
    {
        $templates = StaffSalaryTemplate::with(['allowances', 'deductions'])->orderBy('name')->paginate(20);
        return view('tenant.sms.admin.payroll.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('staff_salary_templates', 'name')->where('tenant_id', tenant('id'))],
            'basic_salary' => 'required|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'allowances' => 'nullable|array',
            'allowances.*.title' => 'nullable|string|max:150',
            'allowances.*.amount' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|array',
            'deductions.*.title' => 'nullable|string|max:150',
            'deductions.*.amount' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            $totals = $this->templateTotals($data);
            $template = StaffSalaryTemplate::create([
                'name' => $data['name'],
                'basic_salary' => $data['basic_salary'],
                'overtime_rate' => $data['overtime_rate'] ?? 0,
                'total_allowances' => $totals['allowances'],
                'total_deductions' => $totals['deductions'],
                'net_salary' => $totals['net'],
            ]);
            $this->syncTemplateItems($template, $data);
        });

        return back()->with('success', 'Salary template saved.');
    }

    public function updateTemplate(Request $request, StaffSalaryTemplate $template)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('staff_salary_templates', 'name')->where('tenant_id', tenant('id'))->ignore($template->id)],
            'basic_salary' => 'required|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'allowances' => 'nullable|array',
            'allowances.*.title' => 'nullable|string|max:150',
            'allowances.*.amount' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|array',
            'deductions.*.title' => 'nullable|string|max:150',
            'deductions.*.amount' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($template, $data) {
            $totals = $this->templateTotals($data);
            $template->update([
                'name' => $data['name'],
                'basic_salary' => $data['basic_salary'],
                'overtime_rate' => $data['overtime_rate'] ?? 0,
                'total_allowances' => $totals['allowances'],
                'total_deductions' => $totals['deductions'],
                'net_salary' => $totals['net'],
            ]);
            $this->syncTemplateItems($template, $data);
        });

        return back()->with('success', 'Salary template updated.');
    }

    public function destroyTemplate(StaffSalaryTemplate $template)
    {
        $template->delete();
        return back()->with('success', 'Salary template deleted.');
    }

    public function assignments(Request $request)
    {
        $employees = $this->employees()
            ->with(['department', 'designation', 'salaryAssignment.template'])
            ->when($request->department_id, fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->designation_id, fn ($q) => $q->where('designation_id', $request->designation_id))
            ->orderBy('name')
            ->paginate(25);

        $templates = StaffSalaryTemplate::where('status', true)->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        return view('tenant.sms.admin.payroll.assignments', compact('employees', 'templates', 'departments', 'designations'));
    }

    public function storeAssignments(Request $request)
    {
        $data = $request->validate([
            'assignments' => 'required|array',
            'assignments.*' => 'nullable|exists:staff_salary_templates,id',
        ]);

        foreach ($data['assignments'] as $employeeId => $templateId) {
            if (!$templateId) {
                continue;
            }

            StaffSalaryAssignment::updateOrCreate(
                ['employee_id' => $employeeId],
                ['staff_salary_template_id' => $templateId, 'effective_from' => now()->toDateString(), 'status' => true]
            );
        }

        return back()->with('success', 'Salary assignments saved.');
    }

    public function payments(Request $request)
    {
        $year = (int) ($request->salary_year ?: now()->year);
        $month = (int) ($request->salary_month ?: now()->month);
        $employees = $this->employees()
            ->with(['department', 'designation', 'salaryAssignment.template'])
            ->orderBy('name')
            ->paginate(25);

        $paidMap = StaffPayslip::where('salary_year', $year)->where('salary_month', $month)->get()->keyBy('employee_id');

        return view('tenant.sms.admin.payroll.payments', compact('employees', 'paidMap', 'year', 'month'));
    }

    public function generatePayment(Request $request, User $employee)
    {
        $data = $request->validate([
            'salary_year' => 'required|integer|min:2000|max:2100',
            'salary_month' => 'required|integer|min:1|max:12',
        ]);

        return redirect()->route('admin.staff-payslips.create', [
            'employee_id' => $employee->id,
            'salary_year' => $data['salary_year'],
            'salary_month' => $data['salary_month'],
        ]);
    }

    public function advances(Request $request)
    {
        $year = (int) ($request->deduct_year ?: now()->year);
        $month = (int) ($request->deduct_month ?: now()->month);
        $advances = StaffAdvanceSalary::with(['employee.designation'])
            ->when($request->filled('deduct_year'), fn ($q) => $q->where('deduct_year', $year))
            ->when($request->filled('deduct_month'), fn ($q) => $q->where('deduct_month', $month))
            ->orderByDesc('id')->paginate(25);
        $employees = $this->employees()->orderBy('name')->get();
        return view('tenant.sms.admin.payroll.advances', compact('advances', 'employees', 'year', 'month'));
    }

    public function storeAdvance(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:users,id',
            'deduct_month_input' => 'required|date_format:Y-m',
            'amount' => 'required|numeric|min:1',
            'reason' => 'nullable|string|max:1000',
        ]);
        [$year, $month] = explode('-', $data['deduct_month_input']);
        $advance = StaffAdvanceSalary::create([
            'employee_id' => $data['employee_id'],
            'deduct_year' => (int) $year,
            'deduct_month' => (int) $month,
            'amount' => $data['amount'],
            'applied_on' => now()->toDateString(),
            'status' => 'pending',
            'reason' => $data['reason'] ?? null,
            'created_by' => auth()->id(),
        ]);

        FinanceApprovalRequest::create([
            'request_type' => 'advance_salary',
            'source_type' => StaffAdvanceSalary::class,
            'source_id' => $advance->id,
            'title' => 'Advance salary for '.$advance->employee?->name,
            'amount' => $advance->amount,
            'requested_by' => auth()->id(),
        ]);
        return back()->with('success', 'Advance salary request saved.');
    }

    public function updateAdvanceStatus(Request $request, StaffAdvanceSalary $advance)
    {
        $request->validate(['status' => 'required|in:pending,approved,rejected']);
        $advance->update(['status' => $request->status]);
        return back()->with('success', 'Advance salary status updated.');
    }

    public function leaveCategories()
    {
        $categories = StaffLeaveCategory::with('designation')->orderBy('name')->paginate(20);
        $designations = Designation::orderBy('name')->get();
        return view('tenant.sms.admin.payroll.leave_categories', compact('categories', 'designations'));
    }

    public function storeLeaveCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'designation_id' => 'nullable|exists:designations,id',
            'days' => 'required|integer|min:0|max:366',
        ]);
        // Blank / absent designation = a general category that applies to ALL staff.
        // Normalise '' to null so the employee form's whereNull('designation_id') matches.
        $designationId = ($data['designation_id'] ?? null) ?: null;
        $role = $designationId ? Designation::findOrFail($designationId)->name : 'All Staff';

        StaffLeaveCategory::create([
            'name'           => $data['name'],
            'designation_id' => $designationId,
            'days'           => $data['days'],
            'role'           => $role,
            'status'         => true,
        ]);

        return back()->with('success', 'Leave category saved.');
    }

    public function loadDefaultLeaveCategories()
    {
        $count = StaffLeaveCategory::createDefaults((string) tenant('id'));

        return back()->with(
            $count > 0 ? 'success' : 'info',
            $count > 0
                ? "Added {$count} recommended leave categor(ies) for all staff — edit the day allowance or scope any to a designation."
                : 'The recommended leave categories are already set up.'
        );
    }

    public function leaveApplications()
    {
        $leaves = StaffLeaveApplication::with(['employee.designation', 'category'])->orderByDesc('id')->paginate(25);
        $employees = $this->employees()->orderBy('name')->get();
        $categories = StaffLeaveCategory::with('designation')->where('status', true)->orderBy('name')->get();

        // Compute leave balance for each application on the page (quota / used / remaining).
        $balanceService = app(\App\Services\LeaveBalanceService::class);
        $balances = [];
        foreach ($leaves as $leave) {
            $balances[$leave->id] = $balanceService->balanceFor(
                $leave->employee_id,
                $leave->staff_leave_category_id,
                \Carbon\Carbon::parse($leave->start_date)->year
            );
        }

        return view('tenant.sms.admin.payroll.leaves', compact('leaves', 'employees', 'categories', 'balances'));
    }

    public function storeLeaveApplication(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:users,id',
            'staff_leave_category_id' => 'required|exists:staff_leave_categories,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:1000',
            'comments' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('tenant/'.tenant('id').'/leave', 'public');
        }
        $data['days'] = $start->diffInDays($end) + 1;
        $data['created_by'] = auth()->id();
        StaffLeaveApplication::create($data);
        return back()->with('success', 'Leave application saved.');
    }

    public function updateLeaveStatus(Request $request, StaffLeaveApplication $leave)
    {
        $request->validate(['status' => 'required|in:pending,accepted,rejected']);

        // Enforce the leave quota on approval.
        if ($request->status === 'accepted') {
            $leave->loadMissing('category');
            $error = app(\App\Services\LeaveBalanceService::class)->checkApproval($leave);
            if ($error) {
                return back()->with('error', $error);
            }
        }

        $leave->update(['status' => $request->status]);
        return back()->with('success', 'Leave status updated.');
    }

    public function awards()
    {
        $awards = StaffAward::with(['employee.designation'])->orderByDesc('given_date')->paginate(25);
        $employees = $this->employees()->orderBy('name')->get();
        return view('tenant.sms.admin.payroll.awards', compact('awards', 'employees'));
    }

    public function storeAward(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:users,id',
            'award_name' => 'required|string|max:150',
            'gift_item' => 'nullable|string|max:150',
            'cash_price' => 'nullable|numeric|min:0',
            'award_reason' => 'nullable|string|max:1000',
            'given_date' => 'required|date',
        ]);

        if ((float) ($data['cash_price'] ?? 0) > 0) {
            FinanceApprovalRequest::create([
                'request_type' => 'cash_award',
                'title' => 'Cash award: '.$data['award_name'],
                'amount' => $data['cash_price'],
                'requested_by' => auth()->id(),
                'metadata' => $data + ['created_by' => auth()->id()],
            ]);

            return back()->with('success', 'Cash award sent to Finance for approval.');
        }

        StaffAward::create($data + ['created_by' => auth()->id()]);
        return back()->with('success', 'Award saved.');
    }

    private function employees()
    {
        return User::whereIn('user_type', [1, 2])->where('is_delete', 0);
    }

    private function templateTotals(array $data): array
    {
        $allowances = collect($data['allowances'] ?? [])->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        $deductions = collect($data['deductions'] ?? [])->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        return [
            'allowances' => $allowances,
            'deductions' => $deductions,
            'net' => max((float) $data['basic_salary'] + $allowances - $deductions, 0),
        ];
    }

    private function syncTemplateItems(StaffSalaryTemplate $template, array $data): void
    {
        $template->items()->delete();
        $rows = [];
        foreach (['allowance' => $data['allowances'] ?? [], 'deduction' => $data['deductions'] ?? []] as $type => $items) {
            foreach ($items as $index => $item) {
                if (blank($item['title'] ?? null) && (float) ($item['amount'] ?? 0) <= 0) {
                    continue;
                }
                $rows[] = [
                    'tenant_id' => tenant('id'),
                    'staff_salary_template_id' => $template->id,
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
            DB::table('staff_salary_template_items')->insert($rows);
        }
    }
}
