<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\Bus;
use App\Models\BusAllotment;
use App\Models\BusAttendance;
use App\Models\BusMaintenance;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\FinanceApprovalRequest;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\OfficeVoucherHead;
use App\Models\TransportFeeCollection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransportController extends Controller
{
    public function dashboard()
    {
        $buses    = Bus::active()->with('allotments')->get();
        $routes   = BusRoute::with('stops')->get();
        $students = BusAllotment::where('status', 'active')->count();

        // Insurance expiry alerts (within 30 days)
        $expiringInsurance = Bus::whereNotNull('insurance_expiry')
            ->whereDate('insurance_expiry', '<=', now()->addDays(30)->toDateString())
            ->whereDate('insurance_expiry', '>=', now()->toDateString())
            ->get();

        // Overdue maintenance (next_due_date in the past)
        $overdueMaintenances = BusMaintenance::where('next_due_date', '<', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->with('bus')
            ->get();

        // Today's attendance summary
        $todayAttendance = BusAttendance::whereDate('attendance_date', today())
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $stats = [
            'buses'         => $buses->count(),
            'routes'        => $routes->count(),
            'students'      => $students,
            'present_today' => $todayAttendance['present'] ?? 0,
        ];

        return view('tenant.sms.admin.transport.index', compact(
            'stats', 'buses', 'routes', 'expiringInsurance', 'overdueMaintenances', 'todayAttendance'
        ));
    }

    public function buses()
    {
        return view('tenant.sms.admin.transport.buses', [
            'buses' => Bus::latest()->get(),
        ]);
    }

    public function storeBus(Request $request)
    {
        Bus::create($this->busData($request));

        return back()->with('success', 'Bus added successfully.');
    }

    public function updateBus(Request $request, Bus $bus)
    {
        $bus->update($this->busData($request));

        return back()->with('success', 'Bus updated successfully.');
    }

    public function destroyBus(Bus $bus)
    {
        $bus->update(['status' => 0]);

        return back()->with('success', 'Bus deactivated.');
    }

    public function busRoutes()
    {
        return view('tenant.sms.admin.transport.routes', [
            'routes' => BusRoute::with('stops')->latest()->get(),
        ]);
    }

    public function storeBusRoute(Request $request)
    {
        BusRoute::create($this->routeData($request));

        return back()->with('success', 'Route added successfully.');
    }

    public function updateBusRoute(Request $request, BusRoute $route)
    {
        $route->update($this->routeData($request));

        return back()->with('success', 'Route updated successfully.');
    }

    public function destroyBusRoute(BusRoute $route)
    {
        // Audit fix #3: also deactivate all allotments on this route
        $deactivated = BusAllotment::where('bus_route_id', $route->id)->where('status', 1)->count();
        BusAllotment::where('bus_route_id', $route->id)->update(['status' => 0]);
        $route->update(['status' => 0]);

        $msg = 'Route deactivated.';
        if ($deactivated > 0) $msg .= " {$deactivated} student allotment(s) also deactivated.";
        return back()->with('success', $msg);
    }

    public function storeBusStop(Request $request, BusRoute $route)
    {
        $data = $request->validate([
            'stop_name'   => ['required', 'string', 'max:255'],
            'stop_order'  => ['nullable', 'integer', 'min:0'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'drop_time'   => ['nullable', 'date_format:H:i'],
            // ── NEW: stop-level pricing ──────────────────────────────────
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        $route->stops()->create(array_merge($data, ['tenant_id' => tenant('id')]));

        return back()->with('success', 'Stop added with fee Rs. ' . number_format($data['monthly_fee'] ?? 0, 2) . '/month.');
    }

    public function updateBusStop(Request $request, BusStop $stop)
    {
        $data = $request->validate([
            'stop_name'   => ['required', 'string', 'max:255'],
            'stop_order'  => ['nullable', 'integer', 'min:0'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'drop_time'   => ['nullable', 'date_format:H:i'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        $stop->update($data);

        return back()->with('success', 'Stop updated.');
    }

    public function destroyBusStop(BusStop $stop)
    {
        // Warn if students are allotted to this stop
        $allotted = BusAllotment::where('bus_stop_id', $stop->id)->where('status', 1)->count();
        if ($allotted > 0) {
            return back()->with('error', "Cannot delete — {$allotted} student(s) allotted to this stop. Remove allotments first.");
        }

        $stop->delete();
        return back()->with('success', 'Stop removed.');
    }

    public function allotments(Request $request)
    {
        $showAll = $request->boolean('show_all');
        $studentsQuery = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0);
        $busStudentCount = (clone $studentsQuery)->where('transport_mode', 'bus')->count();
        if (! $showAll) {
            $studentsQuery->where('transport_mode', 'bus');
        }

        $allotments = BusAllotment::with(['student', 'bus', 'route', 'stop'])
            ->active()
            ->when($request->filled('bus_id'), fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->filled('route_id'), fn ($q) => $q->where('bus_route_id', $request->route_id))
            ->latest()
            ->get();

        return view('tenant.sms.admin.transport.allotments', [
            'allotments' => $allotments,
            'buses' => Bus::active()->get(),
            'routes' => BusRoute::with('stops')->active()->get(),
            'students' => $studentsQuery->orderBy('name')->get(),
            'showAll' => $showAll,
            'busStudentCount' => $busStudentCount,
        ]);
    }

    public function storeAllotment(Request $request)
    {
        $data = $request->validate([
            'student_ids'    => ['required', 'array', 'min:1'],
            'student_ids.*'  => ['integer', 'exists:users,id'],
            'bus_id'         => ['required', 'integer', 'exists:buses,id'],
            'bus_route_id'   => ['required', 'integer', 'exists:bus_routes,id'],
            'bus_stop_id'    => ['required', 'integer', 'exists:bus_stops,id'], // Audit fix #6: required for pricing
            'allotment_type' => ['required', 'in:pickup,drop,both'],
        ]);

        // Validate stop belongs to selected route (cross-tenant/cross-route guard)
        $stop = BusStop::where('id', $data['bus_stop_id'])
            ->where('bus_route_id', $data['bus_route_id'])
            ->first();
        if (! $stop) {
            return back()->withErrors(['bus_stop_id' => 'Selected stop does not belong to the chosen route.'])->withInput();
        }

        $sessionId = AcademicSessionModel::getCurrent()?->id;
        $savedCount = 0;

        DB::transaction(function () use ($data, $sessionId, $stop, &$savedCount) {
            foreach ($data['student_ids'] as $studentId) {
                // Audit fix #4: deactivate any existing active allotment for this student first
                BusAllotment::where('student_id', $studentId)->where('status', 1)->update(['status' => 0]);

                BusAllotment::create([
                    'student_id'          => $studentId,
                    'bus_id'              => $data['bus_id'],
                    'bus_route_id'        => $data['bus_route_id'],
                    'bus_stop_id'         => $data['bus_stop_id'],
                    'allotment_type'      => $data['allotment_type'],
                    'academic_session_id' => $sessionId,
                    'status'              => 1,
                ]);
                $savedCount++;
            }
        });

        // Auto-add transport fee to each student's current draft invoice (v2 system)
        $allotmentSvc = app(\App\Services\Finance\AllotmentFeeService::class);
        $busFee       = (float) ($stop->effective_fee ?? 0);
        $stopLabel    = $stop->stop_name ?? $stop->name ?? 'Transport';
        foreach ($data['student_ids'] as $studentId) {
            $allotmentSvc->addTransportFee($studentId, $busFee, $stopLabel);
        }

        return back()->with('success', "{$savedCount} student(s) allotted to {$stop->stop_name} (Rs. " . number_format($stop->effective_fee, 0) . "/mo). Transport fee added to their invoices.");
    }

    public function destroyAllotment(BusAllotment $allotment)
    {
        $allotment->update(['status' => 0]);

        return back()->with('success', 'Transport allotment removed.');
    }

    public function attendance(Request $request)
    {
        $date = $request->get('date', now()->toDateString());
        $records = BusAllotment::with(['student', 'bus', 'route'])
            ->active()
            ->when($request->filled('bus_id'), fn ($q) => $q->where('bus_id', $request->bus_id))
            ->get();

        return view('tenant.sms.admin.transport.attendance', [
            'date' => $date,
            'buses' => Bus::active()->get(),
            'records' => $records,
            'attendanceMap' => BusAttendance::whereDate('attendance_date', $date)
                ->where('attendance_type', 'pickup')
                ->pluck('status', 'student_id'),
        ]);
    }

    public function storeAttendance(Request $request)
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'attendance_type' => ['required', 'in:pickup,drop'],
            'attendance' => ['required', 'array'],
            'attendance.*.student_id' => ['required', 'integer', 'exists:users,id'],
            'attendance.*.status' => ['required', 'in:present,absent'],
        ]);

        foreach ($data['attendance'] as $row) {
            $allotment = BusAllotment::active()->where('student_id', $row['student_id'])->first();
            if (! $allotment) {
                continue;
            }

            BusAttendance::updateOrCreate(
                [
                    'student_id' => $row['student_id'],
                    'attendance_date' => $data['attendance_date'],
                    'attendance_type' => $data['attendance_type'],
                ],
                [
                    'bus_id' => $allotment->bus_id,
                    'bus_route_id' => $allotment->bus_route_id,
                    'status' => $row['status'],
                    'created_by' => Auth::id(),
                ]
            );
        }

        return back()->with('success', 'Transport attendance saved.');
    }

    public function finance(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        $query = TransportFeeCollection::with(['student', 'bus', 'route'])
            ->whereDate('billing_month', $month . '-01')
            ->when($request->filled('bus_id'), fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        $collections = (clone $query)->latest()->get();

        return view('tenant.sms.admin.transport.finance', [
            'month' => $month,
            'buses' => Bus::active()->get(),
            'routes' => BusRoute::active()->get(),
            'collections' => $collections,
            'summary' => [
                'total_billed'    => (float) $collections->sum('amount'),
                'total_collected' => (float) $collections->sum('paid_amount'),
                // Audit fix #7: 'balance' is not a DB column — compute it
                'total_pending'   => (float) $collections->sum(fn ($c) => $c->amount - $c->paid_amount),
                'count_paid'      => $collections->where('status', 'paid')->count(),
                'count_pending'   => $collections->whereIn('status', ['pending', 'partial'])->count(),
            ],
        ]);
    }

    public function generateTransportInvoices(Request $request)
    {
        $data = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'bus_route_id' => ['nullable', 'integer', 'exists:bus_routes,id'],
        ]);

        // Audit fix #5: load stop relation so we can use stop-level pricing
        $allotments = BusAllotment::with(['route', 'stop'])->active()
            ->when($data['bus_route_id'] ?? null, fn ($q, $routeId) => $q->where('bus_route_id', $routeId))
            ->get();
        $created = 0;
        $skipped = 0;

        foreach ($allotments as $allotment) {
            // Pricing priority: stop → route → 0
            $fee = $allotment->effective_fee;

            if ($fee <= 0) {
                $skipped++;
                continue; // Skip students with no price configured
            }

            $invoice = TransportFeeCollection::firstOrCreate(
                [
                    'student_id'    => $allotment->student_id,
                    'bus_route_id'  => $allotment->bus_route_id,
                    'billing_month' => $data['billing_month'] . '-01',
                ],
                [
                    'bus_id'           => $allotment->bus_id,
                    'bus_allotment_id' => $allotment->id,
                    'amount'           => $fee,
                    'paid_amount'      => 0,
                    'status'           => 'pending',
                ]
            );
            $created += $invoice->wasRecentlyCreated ? 1 : 0;
        }

        $msg = "{$created} invoice(s) generated.";
        if ($skipped > 0) $msg .= " {$skipped} skipped (no fee configured for their stop).";
        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function collectTransportFee($id, Request $request)
    {
        // Audit fix #2: scope to current tenant to prevent IDOR
        $collection = TransportFeeCollection::where('tenant_id', tenant('id'))->findOrFail($id);
        $data = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank,cheque,online'],
            'payment_date' => ['required', 'date'],
            'receipt_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
            'office_account_id' => ['nullable', 'exists:office_accounts,id'],
        ]);

        DB::transaction(function () use ($collection, $data) {
            $paid = min((float) $collection->amount, (float) $collection->paid_amount + (float) $data['payment_amount']);
            $collection->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $collection->amount ? 'paid' : 'partial',
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'receipt_no' => $data['receipt_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'collected_by' => Auth::id(),
            ]);

            $account = ! empty($data['office_account_id'])
                ? OfficeAccount::find($data['office_account_id'])
                : OfficeAccount::first();

            if ($account) {
                $amount = (float) $data['payment_amount'];
                $newBalance = (float) $account->current_balance + $amount;
                $head = OfficeVoucherHead::firstOrCreate(
                    ['name' => 'Transport Fee', 'type' => 'income'],
                    ['status' => true]
                );

                OfficeTransaction::create([
                    'tenant_id' => tenant('id'),
                    'office_account_id' => $account->id,
                    'office_voucher_head_id' => $head->id,
                    'type' => 'deposit',
                    'amount' => $amount,
                    'credit' => $amount,
                    'debit' => 0,
                    'balance_after' => $newBalance,
                    'ref_no' => $data['receipt_no'] ?? null,
                    'pay_via' => $data['payment_method'],
                    'description' => 'Transport fee – '.($collection->student->name ?? 'Student').' – '.$data['payment_date'],
                    'transaction_date' => $data['payment_date'],
                    'created_by' => Auth::id(),
                ]);

                $account->update(['current_balance' => $newBalance]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Payment recorded and posted to ledger.']);
    }

    public function maintenance(Request $request)
    {
        $buses = Bus::active()->orderBy('bus_number')->get();

        $records = BusMaintenance::with(['bus', 'requester', 'approver'])
            ->when($request->bus_id,          fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->type,            fn ($q) => $q->where('type', $request->type))
            ->when($request->approval_status, fn ($q) => $q->where('approval_status', $request->approval_status))
            ->orderByDesc('date')
            ->paginate(20);

        // Only count cost of approved records
        $totalCost = BusMaintenance::approved()
            ->when($request->bus_id, fn ($q) => $q->where('bus_id', $request->bus_id))
            ->sum('cost');

        $pendingCount = BusMaintenance::pending()->count();

        $upcoming = BusMaintenance::where('next_due_date', '>=', now()->toDateString())
                                  ->where('next_due_date', '<=', now()->addDays(30)->toDateString())
                                  ->approved()
                                  ->with('bus')->get();

        return view('tenant.sms.admin.transport.maintenance', compact(
            'buses', 'records', 'totalCost', 'upcoming', 'pendingCount'
        ));
    }

    public function storeMaintenance(Request $request)
    {
        $data = $request->validate([
            'bus_id'        => 'required|exists:buses,id',
            'type'          => 'required|in:service,repair,fuel,inspection,tyre,other',
            'date'          => 'required|date',
            'description'   => 'nullable|string|max:500',
            'estimated_cost' => 'required|numeric|min:0',
            'next_due_date' => 'nullable|date|after_or_equal:date',
            'mileage'       => 'nullable|integer|min:0',
            'done_by'       => 'nullable|string|max:100',
            'priority'      => 'nullable|in:low,normal,urgent',
        ]);

        $maintenance = BusMaintenance::create(array_merge($data, [
            'status'          => 'scheduled',
            'approval_status' => 'pending',
            'cost'            => 0,
            'requested_by'    => Auth::id(),
            'created_by'      => Auth::id(),
        ]));

        FinanceApprovalRequest::create([
            'request_type' => 'transport_maintenance',
            'source_type' => BusMaintenance::class,
            'source_id' => $maintenance->id,
            'title' => 'Transport maintenance for '.($maintenance->bus->bus_number ?? 'bus'),
            'amount' => $maintenance->estimated_cost,
            'requested_by' => Auth::id(),
            'metadata' => [
                'maintenance_type' => $maintenance->type,
                'maintenance_date' => $maintenance->date?->toDateString(),
                'estimated_cost' => $maintenance->estimated_cost,
            ],
        ]);

        return back()->with('success', 'Maintenance request submitted. Awaiting finance approval.');
    }

    public function maintenanceApprovals(Request $request)
    {
        return redirect()->route('admin.finance.approvals.index', [
            'request_type' => 'transport_maintenance',
            'status' => $request->get('approval_status', 'pending'),
        ]);
    }

    public function approveMaintenance(Request $request, BusMaintenance $maintenance)
    {
        if (! $maintenance->isPending()) {
            return back()->with('error', 'This request has already been processed.');
        }

        $data = $request->validate([
            'cost'           => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,bank_transfer,cheque,online',
            'invoice_number' => 'nullable|string|max:80',
            'done_by'        => 'nullable|string|max:100',
            'office_account_id' => 'nullable|exists:office_accounts,id',
        ]);

        DB::transaction(function () use ($maintenance, $data) {
            $maintenance->update(array_merge($data, [
                'approval_status' => 'approved',
                'approved_by'     => Auth::id(),
                'approved_at'     => now(),
                'status'          => 'completed',
            ]));

            $account = ! empty($data['office_account_id'])
                ? OfficeAccount::find($data['office_account_id'])
                : OfficeAccount::first();

            if ($account && (float) $data['cost'] > 0) {
                $amount = (float) $data['cost'];
                $newBalance = (float) $account->current_balance - $amount;
                $head = OfficeVoucherHead::firstOrCreate(
                    ['name' => 'Transport Maintenance', 'type' => 'expense'],
                    ['status' => true]
                );

                OfficeTransaction::create([
                    'tenant_id' => tenant('id'),
                    'office_account_id' => $account->id,
                    'office_voucher_head_id' => $head->id,
                    'type' => 'expense',
                    'amount' => $amount,
                    'credit' => 0,
                    'debit' => $amount,
                    'balance_after' => $newBalance,
                    'ref_no' => $data['invoice_number'] ?? null,
                    'pay_via' => $data['payment_method'],
                    'description' => 'Transport maintenance – '.($maintenance->bus->bus_number ?? 'Bus').' – '.$maintenance->date?->toDateString(),
                    'transaction_date' => $maintenance->date?->toDateString() ?? now()->toDateString(),
                    'created_by' => Auth::id(),
                ]);

                $account->update(['current_balance' => $newBalance]);
            }

            $maintenance->financeApproval?->update([
                'amount' => $data['cost'],
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'office_account_id' => $data['office_account_id'] ?? null,
            ]);
        });

        return back()->with('success', "Maintenance approved. Rs. " . number_format($data['cost'], 0) . " recorded.");
    }

    public function rejectMaintenance(Request $request, BusMaintenance $maintenance)
    {
        if (! $maintenance->isPending()) {
            return back()->with('error', 'This request has already been processed.');
        }

        $data = $request->validate([
            'rejection_reason' => 'required|string|max:300',
        ]);

        $maintenance->update([
            'approval_status'  => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
            'status'           => 'cancelled',
        ]);

        $maintenance->financeApproval?->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'],
        ]);

        return back()->with('success', 'Maintenance request rejected.');
    }

    public function destroyMaintenance(BusMaintenance $maintenance)
    {
        if ($maintenance->isApproved()) {
            return back()->with('error', 'Approved records cannot be deleted — reject first.');
        }
        $maintenance->delete();

        return back()->with('success', 'Request deleted.');
    }

    public function busPass(BusAllotment $allotment)
    {
        $allotment->load(['bus', 'route', 'student']);

        return view('tenant.sms.admin.transport.pass', compact('allotment'));
    }

    public function attendanceReport(Request $request)
    {
        $buses    = Bus::active()->orderBy('bus_number')->get();
        $students = User::where('user_type', 3)->where('status', 1)->orderBy('name')->get(['id', 'name', 'last_name']);

        $records = collect();
        $stats   = [];

        if ($request->filled('student_id') || $request->filled('bus_id')) {
            $query = BusAttendance::with(['bus'])
                ->when($request->student_id, fn ($q) => $q->where('student_id', $request->student_id))
                ->when($request->bus_id,     fn ($q) => $q->where('bus_id', $request->bus_id))
                ->when($request->from,       fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
                ->when($request->to,         fn ($q) => $q->whereDate('attendance_date', '<=', $request->to))
                ->orderByDesc('attendance_date');

            $records = $query->paginate(30)->withQueryString();

            $stats = [
                'total'   => $records->total(),
                'present' => BusAttendance::when($request->student_id, fn ($q) => $q->where('student_id', $request->student_id))
                                           ->when($request->bus_id,    fn ($q) => $q->where('bus_id',      $request->bus_id))
                                           ->when($request->from,      fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
                                           ->when($request->to,        fn ($q) => $q->whereDate('attendance_date', '<=', $request->to))
                                           ->where('status', 'present')->count(),
                'absent'  => BusAttendance::when($request->student_id, fn ($q) => $q->where('student_id', $request->student_id))
                                           ->when($request->bus_id,    fn ($q) => $q->where('bus_id',      $request->bus_id))
                                           ->when($request->from,      fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
                                           ->when($request->to,        fn ($q) => $q->whereDate('attendance_date', '<=', $request->to))
                                           ->where('status', 'absent')->count(),
            ];
        }

        return view('tenant.sms.admin.transport.attendance_report', compact('buses', 'students', 'records', 'stats'));
    }

    private function busData(Request $request): array
    {
        return $request->validate([
            'bus_number' => ['required', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'driver_name' => ['nullable', 'string', 'max:100'],
            'driver_phone' => ['nullable', 'string', 'max:30'],
            'conductor_name' => ['nullable', 'string', 'max:100'],
            'conductor_phone' => ['nullable', 'string', 'max:30'],
            'insurance_expiry' => ['nullable', 'date'],
            'status' => ['required', 'in:0,1'],
        ]);
    }

    private function routeData(Request $request): array
    {
        return $request->validate([
            'route_name' => ['required', 'string', 'max:255'],
            'start_point' => ['nullable', 'string', 'max:255'],
            'end_point' => ['nullable', 'string', 'max:255'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:0,1'],
        ]);
    }
}
