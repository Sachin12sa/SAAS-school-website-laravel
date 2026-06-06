<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\StaffLeaveApplication;
use App\Models\StaffLeaveCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeLeaveController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $categories = $this->availableCategories($user)->get();
        $leaves = StaffLeaveApplication::with('category')
            ->where('employee_id', $user->id)
            ->orderByDesc('id')
            ->paginate(20);

        return view('tenant.sms.employee.leaves.index', compact('user', 'categories', 'leaves'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'staff_leave_category_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:1000',
            'comments' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);

        $category = $this->availableCategories($user)->findOrFail($data['staff_leave_category_id']);
        $start = Carbon::parse($data['start_date']);
        $end   = Carbon::parse($data['end_date']);

        // Audit S6 FIX: count only working days (Mon–Fri), skip weekends
        // A 7-day leave spanning a weekend = 5 working days, not 7
        $workingDays = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            if (! $cursor->isWeekend()) {
                $workingDays++;
            }
            $cursor->addDay();
        }
        $days = $workingDays > 0 ? $workingDays : 1;

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('tenant/'.tenant('id').'/leave', 'public');
        }

        StaffLeaveApplication::create([
            'employee_id' => $user->id,
            'staff_leave_category_id' => $category->id,
            'start_date' => $data['start_date'],
            'end_date'   => $data['end_date'],
            'days'       => $days,  // working days only (Sat/Sun excluded)
            'status' => 'pending',
            'reason' => $data['reason'] ?? null,
            'comments' => $data['comments'] ?? null,
            'attachment' => $data['attachment'] ?? null,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Leave request submitted.');
    }

    private function availableCategories($user)
    {
        return StaffLeaveCategory::with('designation')
            ->where('status', true)
            ->where(function ($query) use ($user) {
                $query->whereNull('designation_id');

                if ($user->designation_id) {
                    $query->orWhere('designation_id', $user->designation_id);
                }
            })
            ->orderBy('name');
    }
}
