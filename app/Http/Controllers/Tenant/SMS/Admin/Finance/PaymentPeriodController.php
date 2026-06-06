<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Helpers\NepaliCalendar;
use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\Finance\PaymentPeriod;
use Illuminate\Http\Request;

class PaymentPeriodController extends Controller
{
    public function index()
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $sessionId = request('session_id', $currentSession?->id);

        $periods = PaymentPeriod::forSession($sessionId)
            ->ordered()
            ->get();

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();

        return view('tenant.sms.admin.finance.payment_periods.index', compact(
            'periods', 'sessions', 'sessionId', 'currentSession'
        ));
    }

    public function seedMonthly(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
        ]);

        $sessionId = $data['academic_session_id'];

        $existing = PaymentPeriod::forSession($sessionId)->monthly()->count();
        if ($existing > 0) {
            return back()->with('error', 'Monthly periods already exist for this session.');
        }

        $months = NepaliCalendar::monthNames();

        foreach ($months as $index => $monthName) {
            PaymentPeriod::create([
                'academic_session_id' => $sessionId,
                'name' => $monthName,
                'period_type' => 'monthly',
                'month_number' => $index + 1,
                'sort_order' => $index + 1,
            ]);
        }

        return back()->with('success', '12 monthly payment periods created.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'name' => 'required|string|max:255',
            'period_type' => 'required|in:term,custom',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'due_date' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        PaymentPeriod::create($data);

        return redirect()->route('admin.finance.payment-periods.index', ['session_id' => $data['academic_session_id']])
            ->with('success', 'Payment period created.');
    }

    public function update(Request $request, PaymentPeriod $paymentPeriod)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'due_date' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $paymentPeriod->update($data);

        return redirect()->route('admin.finance.payment-periods.index', ['session_id' => $paymentPeriod->academic_session_id])
            ->with('success', 'Payment period updated.');
    }

    public function destroy(PaymentPeriod $paymentPeriod)
    {
        $sessionId = $paymentPeriod->academic_session_id;
        $paymentPeriod->delete();

        return redirect()->route('admin.finance.payment-periods.index', ['session_id' => $sessionId])
            ->with('success', 'Payment period deleted.');
    }
}
