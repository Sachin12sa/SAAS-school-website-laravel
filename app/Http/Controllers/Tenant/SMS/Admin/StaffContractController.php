<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAvailability;
use App\Models\StaffContract;
use App\Models\StaffDuty;
use App\Models\User;
use App\Models\WeekModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffContractController extends Controller
{
    public function index(Request $request)
    {
        $staff = $this->staffQuery()
            ->with(['department', 'designation', 'activeStaffContract', 'staffAvailabilities.week'])
            ->orderBy('name')
            ->get();

        $selectedStaff = $request->staff_id ? $staff->firstWhere('id', (int) $request->staff_id) : $staff->first();
        $weeks = WeekModel::getRecord();

        $contracts = StaffContract::with(['staff.department', 'staff.designation'])
            ->when($request->staff_id, fn ($q) => $q->where('staff_id', $request->staff_id))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $duties = StaffDuty::with('staff')
            ->latest('duty_date')
            ->latest('id')
            ->limit(12)
            ->get();

        return view('tenant.sms.admin.employees.contracts', compact(
            'staff',
            'selectedStaff',
            'weeks',
            'contracts',
            'duties'
        ));
    }

    public function storeContract(Request $request)
    {
        $data = $this->validateContract($request);
        $data = $this->applyMinuteConversions($data, $request);

        StaffContract::create($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Staff contract saved successfully.']);
        }

        return back()->with('success', 'Staff contract saved successfully.');
    }

    public function updateContract(Request $request, StaffContract $contract)
    {
        $data = $this->validateContract($request);
        $data = $this->applyMinuteConversions($data, $request);

        $contract->update($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Staff contract updated successfully.']);
        }

        return back()->with('success', 'Staff contract updated successfully.');
    }

    public function saveAvailability(Request $request, User $staff)
    {
        abort_unless(in_array((int) $staff->user_type, [1, 2], true), 404);

        $data = $request->validate([
            'availability' => 'nullable|array',
            'availability.*.is_available' => 'nullable|boolean',
            'availability.*.start_time' => 'nullable|date_format:H:i',
            'availability.*.end_time' => 'nullable|date_format:H:i',
            'availability.*.max_periods_per_day' => 'nullable|integer|min:1|max:20',
            'availability.*.notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($data, $staff) {
            foreach (($data['availability'] ?? []) as $weekId => $row) {
                StaffAvailability::updateOrCreate([
                    'staff_id' => $staff->id,
                    'week_id' => (int) $weekId,
                ], [
                    'is_available' => (bool) ($row['is_available'] ?? false),
                    'start_time' => $row['start_time'] ?: null,
                    'end_time' => $row['end_time'] ?: null,
                    'max_periods_per_day' => $row['max_periods_per_day'] ?: null,
                    'notes' => $row['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.staff.contracts.index', ['staff_id' => $staff->id])
            ->with('success', 'Staff availability updated.');
    }

    public function storeDuty(Request $request)
    {
        $data = $request->validate([
            'staff_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'title' => 'required|string|max:150',
            'duty_type' => 'required|in:gate,exam_invigilation,hostel,transport,administrative,other',
            'duty_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'minutes' => 'nullable|integer|min:0|max:1440',
            'workload_weight' => 'required|numeric|min:0|max:5',
            'payable_amount' => 'nullable|numeric|min:0|max:999999999',
            'status' => 'required|in:scheduled,completed,cancelled',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $data['assigned_by'] = auth()->id();
        $data['minutes'] = $data['minutes'] ?: $this->minutesBetween($data['start_time'] ?? null, $data['end_time'] ?? null);
        $data['payable_amount'] = $data['payable_amount'] ?? 0;

        StaffDuty::create($data);

        return back()->with('success', 'Staff duty added.');
    }

    private function validateContract(Request $request): array
    {
        $data = $request->validate([
            'staff_id'             => ['required', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('is_delete', 0)],
            'employment_type'      => 'required|in:full_time,part_time,hourly,visiting',
            'is_he_faculty'        => 'nullable|boolean',
            'payroll_mode'         => 'required|in:fixed,pro_rata,hourly',
            'payment_basis'        => 'nullable|in:fixed,hourly,per_lecture,credit_hour',
            'per_lecture_rate'     => 'nullable|numeric|min:0|max:999999',
            'credit_hour_rate'     => 'nullable|numeric|min:0|max:999999',
            'contract_start_date'  => 'nullable|date',
            'contract_end_date'    => 'nullable|date|after_or_equal:contract_start_date',
            'base_salary'          => 'nullable|numeric|min:0|max:999999999',
            'target_hours_per_week'=> 'nullable|numeric|min:0|max:168',
            'min_hours_per_week'   => 'nullable|numeric|min:0|max:168',
            'max_hours_per_week'   => 'nullable|numeric|min:0|max:168',
            'hourly_rate'          => 'nullable|numeric|min:0|max:999999999',
            'working_days_count'   => 'nullable|integer|min:1|max:7',
            'overtime_multiplier'  => 'nullable|numeric|min:0|max:10',
            'status'               => 'required|in:active,paused,ended',
            'notes'                => 'nullable|string|max:2000',
        ]);

        $data['is_he_faculty']    = (bool) ($request->is_he_faculty ?? false);
        $data['base_salary']      = $data['base_salary'] ?? 0;
        $data['hourly_rate']      = $data['hourly_rate'] ?? 0;
        $data['per_lecture_rate'] = $data['per_lecture_rate'] ?? 0;
        $data['credit_hour_rate'] = $data['credit_hour_rate'] ?? 0;
        $data['overtime_multiplier'] = $data['overtime_multiplier'] ?? 1;
        $data['payment_basis']    = $data['payment_basis'] ?? 'fixed';

        // Remove hour fields — we convert to minutes separately
        unset($data['target_hours_per_week'], $data['min_hours_per_week'], $data['max_hours_per_week']);

        return $data;
    }

    private function applyMinuteConversions(array $data, Request $request): array
    {
        $data['target_minutes_per_week'] = (int) round(((float) $request->target_hours_per_week) * 60);
        $data['min_minutes_per_week']    = $request->min_hours_per_week   ? (int) round((float) $request->min_hours_per_week * 60)  : null;
        $data['max_minutes_per_week']    = $request->max_hours_per_week   ? (int) round((float) $request->max_hours_per_week * 60)  : null;

        return $data;
    }

    private function staffQuery()
    {
        return User::whereIn('user_type', [1, 2])->where('is_delete', 0);
    }

    private function minutesBetween(?string $start, ?string $end): int
    {
        if (! $start || ! $end) {
            return 0;
        }

        return max(Carbon::createFromFormat('H:i', $start)->diffInMinutes(Carbon::createFromFormat('H:i', $end), false), 0);
    }
}
