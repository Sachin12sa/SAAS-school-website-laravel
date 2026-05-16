<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollAdjustment;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\PayrollTimetableSyncService;
use Illuminate\Http\Request;

class PayrollAdjustmentController extends Controller
{
    public function __construct(
        private PayrollService $service,
        private PayrollTimetableSyncService $timetableSync
    ) {}

    public function index(Request $request)
    {
        $query = PayrollAdjustment::with('employee', 'creator', 'approver')
            ->orderByDesc('id');

        if ($request->filled('period')) {
            $query->forPeriod($request->period);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $adjustments = $query->paginate(30)->withQueryString();

        $employees = User::whereIn('user_type', [1, 2, 5, 6])
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('tenant.sms.admin.payroll.adjustments.index', compact('adjustments', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id'    => 'required|exists:users,id',
            'payroll_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'type'           => 'required|in:earning,deduction',
            'title'          => 'required|string|max:200',
            'amount'         => 'required|numeric|min:0.01',
            'notes'          => 'nullable|string|max:500',
        ]);

        $this->service->createAdjustment($data);

        return back()->with('success', 'Adjustment added.');
    }

    public function updateStatus(Request $request, PayrollAdjustment $payrollAdjustment)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        if ($data['status'] === 'approved') {
            $this->service->approveAdjustment($payrollAdjustment, auth()->id());
        } else {
            $payrollAdjustment->update(['status' => 'rejected']);
        }

        return back()->with('success', 'Adjustment ' . $data['status'] . '.');
    }

    public function syncAttendance(Request $request)
    {
        $data = $request->validate([
            'payroll_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
        ]);

        $count = $this->service->syncAttendanceAdjustments($data['payroll_period']);

        return back()->with('success', "{$count} absence deduction(s) synced for {$data['payroll_period']}.");
    }

    public function syncTimetable(Request $request)
    {
        $data = $request->validate([
            'payroll_period' => 'required|string|regex:/^\d{4}-\d{2}$/',
        ]);

        $count = $this->timetableSync->syncSubstitutions($data['payroll_period']);

        return back()->with('success', "{$count} substitution earning(s) synced for {$data['payroll_period']}.");
    }
}
