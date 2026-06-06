<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\Hostel;
use App\Models\HostelAllotment;
use App\Models\HostelAttendance;
use App\Models\HostelFeeCollection;
use App\Models\HostelGatePass;
use App\Models\HostelRoom;
use App\Models\HostelMaintenance;
use App\Models\HostelRule;
use App\Models\HostelViolation;
use App\Models\FinanceApprovalRequest;
use App\Models\OfficeAccount;
use App\Models\RecurringBillingSchedule;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\FeePayment;
use App\Models\User;
use App\Services\RecurringBillingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HostelDashboardController extends Controller
{
    public function __construct(
        private RecurringBillingService $recurringBilling,
        private \App\Services\Finance\AllotmentFeeService $allotmentFeeService,
    ) {}

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $hostels = Hostel::withCount(['rooms', 'allotments' => fn ($q) => $q->where('status', 'Active')])->get();
        $totalRooms = HostelRoom::count();
        $totalCapacity = HostelRoom::where('is_active', true)->sum('capacity');
        $occupied = HostelAllotment::where('status', 'Active')->count();
        $available = max(0, $totalCapacity - $occupied);
        $occupancyPct = $totalCapacity > 0 ? round(($occupied / $totalCapacity) * 100) : 0;

        $rooms = HostelRoom::with('hostel')->get();
        $allotments = HostelAllotment::with(['student', 'hostel', 'room'])->where('status', 'Active')->orderBy('id', 'desc')->get();
        $gatePasses = HostelGatePass::with(['student', 'hostel'])->orderBy('id', 'desc')->limit(100)->get();
        $violations = HostelViolation::with(['student', 'hostel', 'rule'])->orderBy('id', 'desc')->limit(100)->get();
        $rules = HostelRule::with('hostel')->orderBy('id', 'desc')->get();
        $students = User::where('user_type', 3)->orderBy('name')->get(['id', 'name', 'last_name']);

        return view('tenant.sms.admin.hostel.index', compact(
            'hostels', 'totalRooms', 'occupied', 'available', 'occupancyPct',
            'rooms', 'allotments', 'gatePasses', 'violations', 'rules', 'students'
        ));
    }

    // ── Page Views ───────────────────────────────────────────────────────────

    public function hostelsList()
    {
        $hostels = Hostel::withCount(['rooms', 'allotments' => fn ($q) => $q->where('status', 'Active')])->orderBy('name')->get();

        return view('tenant.sms.admin.hostel.hostels', compact('hostels'));
    }

    public function roomsPage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $rooms = HostelRoom::with('hostel')
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->withCount(['allotments' => fn ($q) => $q->where('status', 'Active')])
            ->orderBy('hostel_id')->orderBy('room_no')->get();

        return view('tenant.sms.admin.hostel.rooms', compact('hostels', 'rooms'));
    }

    public function allotmentsPage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $allotments = HostelAllotment::with(['student', 'hostel', 'room'])
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('allotted_at')->get();
        // By default show only students allocated to hostel accommodation; ?show_all=1 overrides
        $showAll = $request->boolean('show_all');
        $students = User::where('user_type', 3)->where('is_delete', 0)
            ->when(! $showAll, fn ($q) => $q->where('accommodation_type', 'hostel'))
            ->with('programEnrollments:id,student_id,program_id,batch_id')
            ->orderBy('name')->get();
        $hostelStudentCount = User::where('user_type', 3)->where('is_delete', 0)
            ->where('accommodation_type', 'hostel')->count();
        $programs  = HEProgram::getActive();
        $getClass  = ClassModel::getClass();
        $heEnabled = tenant()->hasFeature('higher_education');

        return view('tenant.sms.admin.hostel.allotments', compact('hostels', 'allotments', 'students', 'showAll', 'hostelStudentCount', 'programs', 'getClass', 'heEnabled'));
    }

    public function attendancePage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $date = $request->date ?? today()->toDateString();
        $allotments = HostelAllotment::with('student')
            ->where('status', 'Active')
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->get();
        $attMap = HostelAttendance::where('attendance_date', $date)
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->pluck('status', 'student_id');

        return view('tenant.sms.admin.hostel.attendance', compact('hostels', 'allotments', 'attMap', 'date'));
    }

    public function gatePassesPage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $passes = HostelGatePass::with(['student', 'hostel'])
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('out_at')->get();
        $students = User::where('user_type', 3)->where('is_delete', 0)->orderBy('name')->get();

        return view('tenant.sms.admin.hostel.gate-passes', compact('hostels', 'passes', 'students'));
    }

    public function violationsPage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $violations = HostelViolation::with(['student', 'hostel', 'rule'])
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->orderByDesc('created_at')->get();
        $students = User::where('user_type', 3)->where('is_delete', 0)->orderBy('name')->get();
        $rules = HostelRule::orderBy('title')->get();

        return view('tenant.sms.admin.hostel.violations', compact('hostels', 'violations', 'students', 'rules'));
    }

    public function rulesPage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $rules = HostelRule::with('hostel')
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->orderBy('hostel_id')->orderBy('title')->get();

        return view('tenant.sms.admin.hostel.rules', compact('hostels', 'rules'));
    }

    public function maintenancePage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $rooms = HostelRoom::with('hostel')->orderBy('hostel_id')->orderBy('room_no')->get();
        $records = HostelMaintenance::with(['hostel', 'room', 'requester', 'approver'])
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->approval_status, fn ($q) => $q->where('approval_status', $request->approval_status))
            ->latest('requested_date')
            ->paginate(20);

        $summary = [
            'pending' => HostelMaintenance::where('approval_status', 'pending')->count(),
            'approved' => HostelMaintenance::where('approval_status', 'approved')->count(),
            'completed' => HostelMaintenance::where('status', 'completed')->count(),
            'approvedSpend' => HostelMaintenance::where('approval_status', 'approved')->sum('cost'),
        ];

        return view('tenant.sms.admin.hostel.maintenance', compact('hostels', 'rooms', 'records', 'summary'));
    }

    public function storeMaintenance(Request $request)
    {
        $data = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'hostel_room_id' => 'nullable|exists:hostel_rooms,id',
            'type' => 'required|in:plumbing,electrical,furniture,cleaning,safety,appliance,other',
            'priority' => 'required|in:low,normal,urgent',
            'requested_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'estimated_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            $maintenance = HostelMaintenance::create($data + [
                'requested_by' => Auth::id(),
            ]);

            FinanceApprovalRequest::create([
                'request_type' => 'hostel_maintenance',
                'source_type' => HostelMaintenance::class,
                'source_id' => $maintenance->id,
                'title' => 'Hostel maintenance request #'.$maintenance->id,
                'amount' => $maintenance->estimated_cost,
                'requested_by' => Auth::id(),
                'metadata' => [
                    'priority' => $maintenance->priority,
                    'maintenance_type' => $maintenance->type,
                ],
            ]);
        });

        return back()->with('success', 'Hostel maintenance request sent to Finance.');
    }

    public function completeMaintenance(Request $request, HostelMaintenance $maintenance)
    {
        abort_unless($maintenance->approval_status === 'approved', 422, 'Finance must approve the request before completion.');

        $data = $request->validate([
            'vendor_name' => 'nullable|string|max:150',
            'completion_note' => 'required|string|max:1000',
            'completed_at' => 'required|date',
        ]);

        $maintenance->update($data + ['status' => 'completed']);

        return back()->with('success', 'Hostel maintenance marked completed.');
    }

    // ── Hostels ───────────────────────────────────────────────────────────────

    public function storeHostel(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:Boys,Girls,Staff,Mixed',
            'warden_name' => 'nullable|string|max:100',
            'warden_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $hostel = Hostel::create($data);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Hostel added successfully.', 'hostel' => $hostel]);
        }

        return redirect()->route('admin.hostel.hostels')->with('success', 'Hostel "'.$hostel->name.'" added successfully.');
    }

    // ── Rooms ─────────────────────────────────────────────────────────────────

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'hostel_id'   => 'required|exists:hostels,id',
            'room_no'     => 'required|string|max:20',
            'capacity'    => 'required|integer|min:1|max:50',
            'monthly_fee' => 'nullable|numeric|min:0',
            'has_ac'      => 'nullable|boolean',
            'is_active'   => 'nullable|boolean',
        ]);

        // Audit H4: prevent duplicate room numbers within same hostel
        $exists = HostelRoom::where('hostel_id', $data['hostel_id'])
            ->where('room_no', $data['room_no'])
            ->exists();
        if ($exists) {
            $msg = "Room number \"{$data['room_no']}\" already exists in this hostel.";
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $data['monthly_fee'] = $data['monthly_fee'] ?? 0;
        $data['has_ac']      = $data['has_ac']      ?? false;
        $data['is_active']   = $data['is_active']   ?? true;

        $room = HostelRoom::create($data);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Room added.', 'room' => $room]);
        }

        return redirect()->route('admin.hostel.rooms')->with('success', 'Room "'.$room->room_no.'" added successfully.');
    }

    // ── Allotments ────────────────────────────────────────────────────────────

    public function allotRoom(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:users,id',
            'hostel_id' => 'required|exists:hostels,id',
            'hostel_room_id' => 'required|exists:hostel_rooms,id',
            'allotted_at' => 'required|date',
            'monthly_fee' => 'nullable|numeric|min:0',
            'billing_frequency' => 'nullable|in:monthly,quarterly,yearly,one_time',
            'billing_due_day' => 'nullable|integer|min:1|max:28',
            'generate_fee_now' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:500',
        ]);

        // Check for active allotment for this student
        $existing = HostelAllotment::where('student_id', $data['student_id'])
            ->where('status', 'Active')
            ->first();

        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Student already has an active hostel allotment.'], 422);
            }

            return redirect()->back()->with('error', 'Student already has an active hostel allotment.');
        }

        // Check room capacity
        $room = HostelRoom::findOrFail($data['hostel_room_id']);
        $occupied = HostelAllotment::where('hostel_room_id', $room->id)->where('status', 'Active')->count();

        if ($occupied >= $room->capacity) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Room is full. No beds available.'], 422);
            }

            return redirect()->back()->with('error', 'Room is full. No beds available.');
        }

        // Audit H3: wrap everything — allotment + user update + billing — in ONE transaction
        $allotment = DB::transaction(function () use ($data, $room) {
            $allotment = HostelAllotment::create([
                'student_id'     => $data['student_id'],
                'hostel_id'      => $data['hostel_id'],
                'hostel_room_id' => $data['hostel_room_id'],
                'allotted_at'    => $data['allotted_at'],
                'remarks'        => $data['remarks'] ?? null,
                'status'         => 'Active',
            ]);

            // Update accommodation_type inside transaction so it rolls back if billing fails
            User::whereKey($data['student_id'])->update(['accommodation_type' => 'hostel']);

            $this->recurringBilling->createHostelSchedule($allotment, [
                'amount'      => $data['monthly_fee'] ?? $room->monthly_fee,
                'frequency'   => $data['billing_frequency'] ?? 'monthly',
                'due_day'     => $data['billing_due_day'] ?? 1,
                'start_date'  => $data['allotted_at'],
                'generate_now'=> (bool) ($data['generate_fee_now'] ?? true),
            ]);

            return $allotment;
        });

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Room allotted successfully.', 'allotment' => $allotment]);
        }

        // Auto-add hostel fee line to the student's current draft invoice (v2 system)
        $hostelFeeAmount = (float)($data['monthly_fee'] ?? $allotment->room?->monthly_fee ?? 0);
        $hostelName      = $allotment->hostel?->name ?? 'Hostel';
        $roomNo          = $allotment->room?->room_no ?? '';
        $this->allotmentFeeService->addHostelFee($data['student_id'], $hostelFeeAmount, $hostelName, $roomNo);

        return redirect()->route('admin.hostel.allotments')->with('success', 'Student allotted to room. Hostel fee added to their current invoice draft.');
    }

    public function vacateRoom(Request $request, $id)
    {
        $allotment = HostelAllotment::findOrFail($id);

        if ($allotment->status === 'Vacated') {
            $msg = 'Student has already vacated.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        DB::transaction(function () use ($allotment, $request) {
            $allotment->update([
                'status'     => 'Vacated',
                'vacated_at' => $request->input('vacated_at', today()->toDateString()),
                'remarks'    => $request->input('remarks', $allotment->remarks),
            ]);

            // Audit H2: cancel recurring billing so no more monthly invoices are generated
            $cancelledSchedules = RecurringBillingSchedule::where('billable_id', $allotment->student_id)
                ->where('module', 'hostel')
                ->where('status', 'active')
                ->get();

            foreach ($cancelledSchedules as $schedule) {
                $this->recurringBilling->cancelSchedule($schedule);
            }

            // Revert accommodation_type on the student
            User::whereKey($allotment->student_id)->update(['accommodation_type' => null]);
        });

        $msg = 'Student vacated. ' . ($cancelledSchedules->count() ?? 0) . ' recurring billing schedule(s) cancelled.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Student vacated and billing stopped.']);
        }

        return redirect()->route('admin.hostel.allotments')->with('success', 'Student vacated and hostel billing stopped.');
    }

    // ── Room Transfer (Audit H10: new feature) ────────────────────────────────

    public function transferRoom(Request $request)
    {
        $data = $request->validate([
            'allotment_id'       => 'required|exists:hostel_allotments,id',
            'new_hostel_room_id' => 'required|exists:hostel_rooms,id',
            'transfer_date'      => 'required|date',
            'remarks'            => 'nullable|string|max:500',
        ]);

        $allotment = HostelAllotment::findOrFail($data['allotment_id']);

        if ($allotment->status !== 'Active') {
            return back()->with('error', 'Can only transfer an active allotment.');
        }

        $newRoom = HostelRoom::findOrFail($data['new_hostel_room_id']);
        $occupied = HostelAllotment::where('hostel_room_id', $newRoom->id)->where('status', 'Active')->count();

        if ($occupied >= $newRoom->capacity) {
            return back()->with('error', "Target room {$newRoom->room_no} is full ({$newRoom->capacity}/{$newRoom->capacity}).");
        }

        DB::transaction(function () use ($allotment, $newRoom, $data) {
            $oldRoom = $allotment->hostel_room_id;
            $allotment->update([
                'hostel_room_id' => $newRoom->id,
                'hostel_id'      => $newRoom->hostel_id,
                'remarks'        => ($data['remarks'] ?? '') . " [Transferred from Room #{$oldRoom} on {$data['transfer_date']}]",
            ]);

            // Update recurring billing amount if new room has different fee
            if ($newRoom->monthly_fee > 0) {
                RecurringBillingSchedule::where('billable_id', $allotment->student_id)
                    ->where('module', 'hostel')
                    ->where('status', 'active')
                    ->update(['amount' => $newRoom->monthly_fee]);
            }
        });

        return back()->with('success', "Student transferred to room {$newRoom->room_no}.");
    }

    // ── Attendance ────────────────────────────────────────────────────────────

    public function markAttendance(Request $request)
    {
        $data = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'attendance_date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:users,id',
            'attendance.*.status' => 'required|in:Present,Absent,On_Leave,Late_Entry',
            'attendance.*.remarks' => 'nullable|string|max:255',
        ]);

        $userId = Auth::id();
        $saved = 0;

        foreach ($data['attendance'] as $row) {
            HostelAttendance::updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'student_id' => $row['student_id'],
                    'attendance_date' => $data['attendance_date'],
                ],
                [
                    'hostel_id' => $data['hostel_id'],
                    'status' => $row['status'],
                    'remarks' => $row['remarks'] ?? null,
                    'marked_by' => $userId,
                ]
            );
            $saved++;
        }

        $msg = "Attendance saved for {$saved} student(s).";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('admin.hostel.attendance-page')->with('success', $msg);
    }

    // ── Rules ─────────────────────────────────────────────────────────────────

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'hostel_id' => 'nullable|exists:hostels,id',
            'title' => 'required|string|max:200',
            'rule_description' => 'required|string',
            'penalty_amount' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $rule = HostelRule::create($data);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Rule added.', 'rule' => $rule]);
        }

        return redirect()->route('admin.hostel.rules-page')->with('success', 'Rule "'.$rule->title.'" added.');
    }

    // ── Gate Passes ───────────────────────────────────────────────────────────

    public function storeGatePass(Request $request)
    {
        $data = $request->validate([
            'student_id'         => 'required|exists:users,id',
            'hostel_id'          => 'required|exists:hostels,id',
            'out_at'             => 'required|date',
            'expected_return_at' => 'required|date|after:out_at',
            'purpose'            => 'nullable|string|max:255',
        ]);

        // Audit H6: verify student is actually allotted to this hostel
        $isHostelStudent = HostelAllotment::where('student_id', $data['student_id'])
            ->where('hostel_id', $data['hostel_id'])
            ->where('status', 'Active')
            ->exists();

        if (! $isHostelStudent) {
            $msg = 'Student does not have an active allotment in this hostel.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        // Block if student already has an open pass (still Outside)
        $openPass = HostelGatePass::where('student_id', $data['student_id'])
            ->where('status', 'Outside')
            ->exists();
        if ($openPass) {
            $msg = 'Student already has an open gate pass. Mark them as returned first.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $pass = HostelGatePass::create(array_merge($data, [
            'status'      => 'Outside',
            'approved_by' => Auth::id(),
        ]));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Gate pass issued.', 'gate_pass' => $pass]);
        }

        return redirect()->route('admin.hostel.gate-passes-page')->with('success', 'Gate pass issued successfully.');
    }

    public function returnGatePass(Request $request, $id)
    {
        $pass = HostelGatePass::findOrFail($id);

        // Audit H7: prevent marking already-returned pass as returned again
        if ($pass->status === 'Returned') {
            $msg = 'This gate pass is already marked as returned.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $returnedAt = $request->input('returned_at', now()->toDateTimeString());

        // Auto-detect late return
        $isLate = $pass->expected_return_at && Carbon::parse($returnedAt)->gt(Carbon::parse($pass->expected_return_at));

        $pass->update([
            'returned_at' => $returnedAt,
            'status'      => 'Returned',
        ]);

        $msg = $isLate
            ? 'Student marked returned (⚠ Late return — arrived after expected time).'
            : 'Student marked as returned.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'is_late' => $isLate]);
        }

        return redirect()->route('admin.hostel.gate-passes-page')->with('success', $msg);
    }

    /**
     * Auto-flag gate passes where expected_return_at has passed and student is still 'Outside'.
     * Called by the daily scheduler at 06:00.
     */
    public function flagOverdueGatePasses(): void
    {
        HostelGatePass::where('status', 'Outside')
            ->where('expected_return_at', '<', now())
            ->update(['status' => 'Overdue']);
    }

    // ── Violations ────────────────────────────────────────────────────────────

    public function storeViolation(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:users,id',
            'hostel_id' => 'required|exists:hostels,id',
            'hostel_rule_id' => 'nullable|exists:hostel_rules,id',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'fine_amount' => 'nullable|numeric|min:0',
            'reported_at' => 'required|date',
        ]);

        // Audit H8: auto-fill fine from rule's penalty_amount if not manually set
        if (empty($data['fine_amount']) && ! empty($data['hostel_rule_id'])) {
            $rule = HostelRule::find($data['hostel_rule_id']);
            if ($rule && $rule->penalty_amount > 0) {
                $data['fine_amount'] = $rule->penalty_amount;
            }
        }

        $violation = HostelViolation::create(array_merge($data, ['reported_by' => Auth::id()]));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Violation recorded.', 'violation' => $violation]);
        }

        return redirect()->route('admin.hostel.violations-page')->with('success', 'Violation recorded successfully.');
    }

    public function collectViolationFine(Request $request, HostelViolation $violation)
    {
        $data = $request->validate([
            'payment_method' => 'required|in:cash,bank,cheque,online',
            'payment_date' => 'required|date',
            'office_account_id' => 'nullable|exists:office_accounts,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        abort_if($violation->fine_status === 'paid', 422, 'This fine is already paid.');
        abort_if((float) $violation->fine_amount <= 0, 422, 'This violation has no fine amount.');

        DB::transaction(function () use ($violation, $data) {
            $violation->update([
                'fine_status' => 'paid',
                'fine_payment_method' => $data['payment_method'],
                'fine_paid_at' => $data['payment_date'],
                'fine_collected_by' => Auth::id(),
                'fine_note' => $data['remarks'] ?? null,
            ]);

            $account = ! empty($data['office_account_id']) ? OfficeAccount::find($data['office_account_id']) : OfficeAccount::first();
            if ($account) {
                $amount = (float) $violation->fine_amount;
                $head = OfficeVoucherHead::firstOrCreate(['name' => 'Hostel Violation Fine', 'type' => 'income'], ['status' => true]);
                $newBalance = (float) $account->current_balance + $amount;

                OfficeTransaction::create([
                    'tenant_id' => tenant('id'),
                    'office_account_id' => $account->id,
                    'office_voucher_head_id' => $head->id,
                    'type' => 'deposit',
                    'amount' => $amount,
                    'credit' => $amount,
                    'debit' => 0,
                    'balance_after' => $newBalance,
                    'pay_via' => $data['payment_method'],
                    'description' => 'Hostel violation fine – '.($violation->student->name ?? 'Student'),
                    'transaction_date' => $data['payment_date'],
                    'created_by' => Auth::id(),
                ]);

                $account->update(['current_balance' => $newBalance]);
            }
        });

        return back()->with('success', 'Violation fine collected and posted to ledger.');
    }

    public function requestViolationFineWaiver(Request $request, HostelViolation $violation)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);
        abort_if($violation->fine_status === 'paid', 422, 'Paid fines cannot be waived.');

        FinanceApprovalRequest::create([
            'request_type' => 'hostel_fine_waiver',
            'source_type' => HostelViolation::class,
            'source_id' => $violation->id,
            'title' => 'Hostel fine waiver',
            'amount' => (float) $violation->fine_amount,
            'requested_by' => Auth::id(),
            'metadata' => ['reason' => $data['reason']],
        ]);

        return back()->with('success', 'Hostel fine waiver sent to Finance for approval.');
    }

    // ── Finance ───────────────────────────────────────────────────────────────

    public function financePage(Request $request)
    {
        $hostels = Hostel::where('is_active', 1)->orderBy('name')->get();
        $month = $request->month ?? now()->format('Y-m');
        $monthStart = Carbon::parse($month.'-01')->startOfMonth()->toDateString();

        $collections = HostelFeeCollection::with(['student', 'hostel'])
            ->where('billing_month', $monthStart)
            ->when($request->hostel_id, fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')->get();

        $summary = [
            'total_billed' => $collections->sum('amount'),
            'total_collected' => $collections->sum('paid_amount'),
            'total_pending' => $collections->where('status', '!=', 'paid')->sum(fn ($c) => $c->amount - $c->paid_amount),
            'count_paid' => $collections->where('status', 'paid')->count(),
            'count_pending' => $collections->whereIn('status', ['pending', 'partial'])->count(),
        ];

        return view('tenant.sms.admin.hostel.finance', compact('hostels', 'collections', 'summary', 'month'));
    }

    public function generateInvoices(Request $request)
    {
        $data = $request->validate([
            'billing_month' => 'required|date_format:Y-m',
            'hostel_id' => 'nullable|exists:hostels,id',
        ]);

        $monthStart = Carbon::parse($data['billing_month'].'-01')->startOfMonth()->toDateString();

        $query = HostelAllotment::with(['room'])->where('status', 'Active');
        if (! empty($data['hostel_id'])) {
            $query->where('hostel_id', $data['hostel_id']);
        }
        $allotments = $query->get();

        $created = 0;
        $skipped = 0;

        foreach ($allotments as $allotment) {
            $fee = (float) ($allotment->room?->monthly_fee ?? 0);

            // Audit H5: skip Rs. 0 invoices — no room fee configured
            if ($fee <= 0) {
                $skipped++;
                continue;
            }

            $exists = HostelFeeCollection::where('student_id', $allotment->student_id)
                ->where('billing_month', $monthStart)->exists();

            if (! $exists) {
                HostelFeeCollection::create([
                    'student_id'         => $allotment->student_id,
                    'hostel_id'          => $allotment->hostel_id,
                    'hostel_allotment_id'=> $allotment->id,
                    'billing_month'      => $monthStart,
                    'amount'             => $fee,
                    'paid_amount'        => 0,
                    'status'             => 'pending',
                ]);

                // Audit H1: only create recurring schedule if none exists yet
                $scheduleExists = RecurringBillingSchedule::where('billable_id', $allotment->student_id)
                    ->where('module', 'hostel')
                    ->where('status', 'active')
                    ->exists();

                if (! $scheduleExists) {
                    $this->recurringBilling->createHostelSchedule($allotment, [
                        'amount'      => $fee,
                        'frequency'   => 'monthly',
                        'start_date'  => $monthStart,
                        'generate_now'=> true,
                    ]);
                }

                $created++;
            }
        }

        $msg = "{$created} invoice(s) generated.";
        if ($skipped > 0) $msg .= " {$skipped} skipped (no room fee configured).";

        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function collectHostelFee(Request $request, $id)
    {
        $collection = HostelFeeCollection::findOrFail($id);
        $data = $request->validate([
            'payment_amount'    => 'required|numeric|min:0.01',
            'payment_method'    => 'required|in:cash,bank,cheque,online',
            'payment_date'      => 'required|date',
            'receipt_no'        => 'nullable|string|max:50',
            'remarks'           => 'nullable|string|max:500',
            'office_account_id' => 'nullable|exists:office_accounts,id',
        ]);

        $newPaid = $collection->paid_amount + $data['payment_amount'];
        $status  = $newPaid >= $collection->amount ? 'paid' : 'partial';

        DB::transaction(function () use ($collection, $data, $newPaid, $status) {
            $collection->update([
                'paid_amount'    => min($newPaid, $collection->amount),
                'status'         => $status,
                'payment_date'   => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'receipt_no'     => $data['receipt_no'] ?? null,
                'remarks'        => $data['remarks'] ?? null,
                'collected_by'   => Auth::id(),
            ]);

            if ($collection->student_fee_id) {
                $studentFee = $collection->studentFee;
                $studentFee?->update([
                    'paid_amount'    => min((float) $newPaid, (float) $collection->amount),
                    'status'         => $status === 'paid' ? 'paid' : 'partial',
                    'payment_date'   => $data['payment_date'],
                    'payment_method' => $data['payment_method'],
                    'transaction_id' => $data['receipt_no'] ?? null,
                    'remarks'        => $data['remarks'] ?? $studentFee->remarks,
                    'collected_by'   => Auth::id(),
                ]);

                if ($studentFee) {
                    FeePayment::create([
                        'student_fee_id' => $studentFee->id,
                        'amount'         => $data['payment_amount'],
                        'payment_method' => $data['payment_method'],
                        'payment_date'   => $data['payment_date'],
                        'transaction_id' => $data['receipt_no'] ?? null,
                        'remarks'        => $data['remarks'] ?? 'Hostel fee collection',
                        'collected_by'   => Auth::id(),
                    ]);
                }
            }

            // Post to accounting ledger
            $account = $data['office_account_id']
                ? OfficeAccount::find($data['office_account_id'])
                : OfficeAccount::first();

            if ($account) {
                $amount     = (float) $data['payment_amount'];
                $newBalance = (float) $account->current_balance + $amount;

                OfficeTransaction::create([
                    'tenant_id'         => tenant('id'),
                    'office_account_id' => $account->id,
                    'type'              => 'deposit',
                    'amount'            => $amount,
                    'credit'            => $amount,
                    'debit'             => 0,
                    'balance_after'     => $newBalance,
                    'ref_no'            => $data['receipt_no'] ?? null,
                    'pay_via'           => $data['payment_method'],
                    'description'       => 'Hostel fee – ' . ($collection->student->name ?? 'Student') . ' – ' . $data['payment_date'],
                    'transaction_date'  => $data['payment_date'],
                    'created_by'        => Auth::id(),
                ]);

                $account->update(['current_balance' => $newBalance]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Payment recorded and posted to ledger.', 'status' => $status]);
    }

    // ── AJAX Helpers ──────────────────────────────────────────────────────────

    public function roomsByHostel($hostelId)
    {
        $rooms = HostelRoom::where('hostel_id', $hostelId)
            ->where('is_active', true)
            ->withCount(['allotments' => fn ($q) => $q->where('status', 'Active')])
            ->orderBy('room_no')
            ->get(['id', 'room_no', 'capacity', 'monthly_fee', 'has_ac']);

        $rooms = $rooms->map(function ($room) {
            return [
                'id' => $room->id,
                'room_no' => $room->room_no,
                'capacity' => $room->capacity,
                'occupied' => $room->allotments_count,
                'available' => max(0, $room->capacity - $room->allotments_count),
                'monthly_fee' => $room->monthly_fee,
                'has_ac' => $room->has_ac,
            ];
        });

        return response()->json(['success' => true, 'rooms' => $rooms]);
    }

    public function roomsForStudent(Request $request)
    {
        $studentId = $request->student_id;
        $hostelId = $request->hostel_id;

        $query = HostelRoom::where('is_active', true)
            ->withCount(['allotments' => fn ($q) => $q->where('status', 'Active')]);

        if ($hostelId) {
            $query->where('hostel_id', $hostelId);
        }

        $rooms = $query->orderBy('room_no')->get(['id', 'hostel_id', 'room_no', 'capacity'])
            ->filter(fn ($r) => $r->allotments_count < $r->capacity)
            ->map(fn ($r) => [
                'id' => $r->id,
                'room_no' => $r->room_no,
                'capacity' => $r->capacity,
                'occupied' => $r->allotments_count,
            ])->values();

        return response()->json(['success' => true, 'rooms' => $rooms]);
    }
}
