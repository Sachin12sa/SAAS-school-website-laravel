<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollAttendanceLock;
use App\Services\PayrollService;
use Illuminate\Http\Request;

class PayrollAttendanceLockController extends Controller
{
    public function __construct(private PayrollService $service) {}

    public function index()
    {
        $locks = PayrollAttendanceLock::with('lockedByUser')
            ->orderByDesc('locked_month')
            ->paginate(24);

        return view('tenant.sms.admin.payroll.attendance_locks.index', compact('locks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'locked_month' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'notes'        => 'nullable|string|max:500',
        ]);

        $this->service->lockAttendance($data['locked_month'], auth()->id(), $data['notes'] ?? null);

        return back()->with('success', 'Attendance locked for ' . $data['locked_month'] . '.');
    }

    public function destroy(PayrollAttendanceLock $payrollAttendanceLock)
    {
        $this->service->unlockAttendance($payrollAttendanceLock);

        return back()->with('success', 'Attendance unlocked for ' . $payrollAttendanceLock->locked_month . '.');
    }
}
