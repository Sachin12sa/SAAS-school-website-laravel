<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\CanteenChargeSetting;
use App\Models\CanteenTransaction;
use App\Models\CanteenWallet;
use App\Models\ClassModel;
use App\Models\CoachingFeeSetting;
use App\Models\FeeType;
use App\Models\HostelFeeCollection;
use App\Models\RecurringBillingSchedule;
use App\Models\SiteSetting;
use App\Models\StudentFee;
use App\Models\TransportFeeCollection;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * OtherCollectionsController
 *
 * Finance section hub for: Hostel Fees, Transport Fees, Coaching Fees, Canteen
 * All accessible from Finance → Other Collections
 */
class OtherCollectionsController extends Controller
{
    public function __construct(private FeeService $feeService) {}

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function index()
    {
        $hostelPending    = HostelFeeCollection::where('status', '!=', 'paid')->count();
        $transportPending = TransportFeeCollection::where('status', '!=', 'paid')->count();
        $coachingPending  = StudentFee::whereHas('feeType', fn ($q) => $q->where('fee_category', 'coaching'))
            ->where('status', '!=', 'paid')->where('is_delete', 0)->count();
        $canteenStudents  = CanteenWallet::count();

        $hostelTotal    = HostelFeeCollection::where('status', '!=', 'paid')->sum(DB::raw('amount - paid_amount'));
        $transportTotal = TransportFeeCollection::where('status', '!=', 'paid')->sum(DB::raw('amount - paid_amount'));
        $coachingTotal  = StudentFee::whereHas('feeType', fn ($q) => $q->where('fee_category', 'coaching'))
            ->where('status', '!=', 'paid')->where('is_delete', 0)->sum(DB::raw('final_amount - paid_amount'));

        return view('tenant.sms.admin.fee.other.index', compact(
            'hostelPending', 'transportPending', 'coachingPending', 'canteenStudents',
            'hostelTotal', 'transportTotal', 'coachingTotal'
        ));
    }

    // ── HOSTEL FEES ───────────────────────────────────────────────────────────

    public function hostel(Request $request)
    {
        $query = HostelFeeCollection::with(['student.myClass', 'hostel'])
            ->when($request->filled('status'),    fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('hostel_id'), fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('student', function ($sq) use ($request) {
                    $like = '%' . $request->search . '%';
                    $sq->where('name', 'like', $like)
                       ->orWhere('last_name', 'like', $like)
                       ->orWhere('admission_number', 'like', $like);
                });
            })
            ->orderByDesc('billing_month');

        $summary = [
            'pending' => HostelFeeCollection::where('status', 'pending')->sum(DB::raw('amount - paid_amount')),
            'paid'    => HostelFeeCollection::where('status', 'paid')->sum('paid_amount'),
            'partial' => HostelFeeCollection::where('status', 'partial')->sum(DB::raw('amount - paid_amount')),
        ];

        $hostels = \App\Models\Hostel::orderBy('name')->get(['id', 'name']);

        return view('tenant.sms.admin.fee.other.hostel', [
            'records' => $query->paginate(25)->withQueryString(),
            'summary' => $summary,
            'hostels' => $hostels,
        ]);
    }

    public function hostelCollect(Request $request, int $id)
    {
        $request->validate([
            'paid_amount'    => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank,online',
            'payment_date'   => 'required|date',
            'remarks'        => 'nullable|string|max:255',
        ]);

        $collection = HostelFeeCollection::findOrFail($id);
        if ($collection->status === 'paid') {
            return back()->with('error', 'Already fully paid.');
        }

        $balance  = max(0, (float) $collection->amount - (float) $collection->paid_amount);
        $paying   = min($request->paid_amount, $balance);
        $newPaid  = (float) $collection->paid_amount + $paying;
        $newStatus = $newPaid >= (float) $collection->amount ? 'paid' : 'partial';

        DB::transaction(function () use ($collection, $paying, $newPaid, $newStatus, $request) {
            $collection->update([
                'paid_amount'    => $newPaid,
                'status'         => $newStatus,
                'payment_date'   => $request->payment_date,
                'payment_method' => $request->payment_method,
                'collected_by'   => Auth::id(),
                'remarks'        => $request->remarks,
            ]);

            // Also sync to the linked student_fee if exists
            if ($collection->student_fee_id) {
                $sf = StudentFee::find($collection->student_fee_id);
                if ($sf) {
                    $sfNewPaid   = (float) $sf->paid_amount + $paying;
                    $sfNewStatus = $sfNewPaid >= (float) $sf->final_amount ? 'paid' : 'partial';
                    $sf->update(['paid_amount' => $sfNewPaid, 'status' => $sfNewStatus]);
                }
            }
        });

        return back()->with('success', "Rs. " . number_format($paying, 2) . " collected for hostel fee.");
    }

    // ── TRANSPORT FEES ────────────────────────────────────────────────────────

    public function transport(Request $request)
    {
        $query = TransportFeeCollection::with(['student.myClass', 'bus', 'route'])
            ->when($request->filled('status'),   fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('bus_id'),   fn ($q) => $q->where('bus_id', $request->bus_id))
            ->when($request->filled('month'),    fn ($q) => $q->where('billing_month', $request->month . '-01'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('student', function ($sq) use ($request) {
                    $like = '%' . $request->search . '%';
                    $sq->where('name', 'like', $like)
                       ->orWhere('last_name', 'like', $like)
                       ->orWhere('admission_number', 'like', $like);
                });
            })
            ->orderByDesc('billing_month');

        $summary = [
            'pending' => TransportFeeCollection::where('status', 'pending')->sum(DB::raw('amount - paid_amount')),
            'paid'    => TransportFeeCollection::where('status', 'paid')->sum('paid_amount'),
        ];

        $buses = \App\Models\Bus::orderBy('bus_number')->get(['id', 'bus_number']);

        return view('tenant.sms.admin.fee.other.transport', [
            'records' => $query->paginate(25)->withQueryString(),
            'summary' => $summary,
            'buses'   => $buses,
        ]);
    }

    public function transportCollect(Request $request, int $id)
    {
        $request->validate([
            'paid_amount'    => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank,online',
            'payment_date'   => 'required|date',
        ]);

        $collection = TransportFeeCollection::findOrFail($id);
        if ($collection->status === 'paid') {
            return back()->with('error', 'Already fully paid.');
        }

        $balance  = max(0, (float) $collection->amount - (float) $collection->paid_amount);
        $paying   = min($request->paid_amount, $balance);
        $newPaid  = (float) $collection->paid_amount + $paying;
        $newStatus = $newPaid >= (float) $collection->amount ? 'paid' : 'partial';

        DB::transaction(function () use ($collection, $paying, $newPaid, $newStatus, $request) {
            $collection->update([
                'paid_amount'    => $newPaid,
                'status'         => $newStatus,
                'payment_date'   => $request->payment_date,
                'payment_method' => $request->payment_method,
                'collected_by'   => Auth::id(),
            ]);

            if ($collection->student_fee_id) {
                $sf = StudentFee::find($collection->student_fee_id);
                if ($sf) {
                    $sfNewPaid   = (float) $sf->paid_amount + $paying;
                    $sfNewStatus = $sfNewPaid >= (float) $sf->final_amount ? 'paid' : 'partial';
                    $sf->update(['paid_amount' => $sfNewPaid, 'status' => $sfNewStatus]);
                }
            }
        });

        return back()->with('success', "Rs. " . number_format($paying, 2) . " collected for transport fee.");
    }

    // ── COACHING FEES ─────────────────────────────────────────────────────────

    public function coaching(Request $request)
    {
        // Use $coachingSetting (NOT $settings) — TenantComposer overwrites $settings globally
        $coachingSetting = CoachingFeeSetting::where('coaching_type', 'school_coaching')->first();

        // Show ALL students — admin selects who to assign coaching fee to.
        // No longer requires coaching_center = school_coaching pre-set.
        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->with(['myClass'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%' . $request->search . '%';
                $q->where(fn ($s) => $s->where('name', 'like', $like)->orWhere('last_name', 'like', $like));
            })
            ->orderBy('class_id')->orderBy('name')
            ->paginate(50)->withQueryString();

        // Get coaching fee type (auto-create if missing)
        $coachingFeeType = FeeType::firstOrCreate(
            ['name' => 'Coaching Fee', 'is_delete' => 0],
            ['amount' => $coachingSetting?->monthly_amount ?? 0, 'frequency' => 'monthly',
             'fee_category' => 'coaching', 'status' => 1, 'created_by' => Auth::id()]
        );

        // Pending coaching fees for the list
        $pendingFees = StudentFee::with(['student.myClass'])
            ->where('fee_type_id', $coachingFeeType->id)
            ->where('status', '!=', 'paid')
            ->where('is_delete', 0)
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->orderByDesc('due_date')
            ->get();

        // Which students already have a coaching fee for today's month (to show checkmark)
        $alreadyAssignedThisMonth = StudentFee::where('fee_type_id', $coachingFeeType->id)
            ->where('is_delete', 0)
            ->whereMonth('due_date', now()->month)
            ->whereYear('due_date', now()->year)
            ->pluck('student_id')
            ->toArray();

        $classes = ClassModel::orderBy('name')->get();

        return view('tenant.sms.admin.fee.other.coaching', compact(
            'students', 'coachingSetting', 'coachingFeeType',
            'pendingFees', 'classes', 'alreadyAssignedThisMonth'
        ));
    }

    /**
     * Assign coaching fee to selected students (by student_ids[]) for a given month.
     * Admin selects via checkboxes — no coaching_center pre-enrollment needed.
     */
    public function coachingAssign(Request $request)
    {
        $request->validate([
            'student_ids'  => 'required|array|min:1',
            'student_ids.*'=> 'integer|exists:users,id',
            'amount'       => 'required|numeric|min:1',
            'due_date'     => 'required|date',
        ]);

        $coachingFeeType = FeeType::firstOrCreate(
            ['name' => 'Coaching Fee', 'is_delete' => 0],
            ['amount' => $request->amount, 'frequency' => 'monthly',
             'fee_category' => 'coaching', 'status' => 1, 'created_by' => Auth::id()]
        );

        $students = User::whereIn('id', $request->student_ids)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->get();

        $assigned = 0;
        foreach ($students as $student) {
            // Skip if already assigned for same due date
            $exists = StudentFee::where('student_id', $student->id)
                ->where('fee_type_id', $coachingFeeType->id)
                ->where('due_date', $request->due_date)
                ->where('is_delete', 0)->exists();

            if (! $exists) {
                StudentFee::create([
                    'student_id'   => $student->id,
                    'class_id'     => $student->class_id,
                    'fee_type_id'  => $coachingFeeType->id,
                    'amount'       => $request->amount,
                    'final_amount' => $request->amount,
                    'due_date'     => $request->due_date,
                    'paid_amount'  => 0,
                    'status'       => 'pending',
                    'created_by'   => Auth::id(),
                ]);
                $assigned++;
            }
        }

        return back()->with('success', "Coaching fee assigned to {$assigned} student(s). Duplicates skipped.");
    }

    // ── CANTEEN FEES ──────────────────────────────────────────────────────────

    public function canteen(Request $request)
    {
        $students = User::where('user_type', 3)
            ->where('canteen_enrolled', true)
            ->where('is_delete', 0)
            ->with(['myClass'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%' . $request->search . '%';
                $q->where(fn ($s) => $s->where('name', 'like', $like)->orWhere('last_name', 'like', $like));
            })
            ->orderBy('name')
            ->get();

        $studentIds = $students->pluck('id');
        $wallets = CanteenWallet::whereIn('student_id', $studentIds)->get()->keyBy('student_id');

        $totalBalance    = $wallets->sum('balance');
        $totalLoaded     = $wallets->sum('total_loaded');
        $totalSpent      = $wallets->sum('total_spent');

        $recentTxns = CanteenTransaction::with('student')
            ->orderByDesc('created_at')->limit(20)->get();

        $classes = ClassModel::orderBy('name')->get();

        // Fixed charge settings (per class + global)
        $chargeSettings = CanteenChargeSetting::with('myClass')
            ->orderByRaw('class_id IS NULL DESC')   // global first
            ->orderBy('class_id')
            ->get();

        return view('tenant.sms.admin.fee.other.canteen', compact(
            'students', 'wallets', 'totalBalance', 'totalLoaded', 'totalSpent',
            'recentTxns', 'classes', 'chargeSettings'
        ));
    }

    public function canteenWalletLoad(Request $request)
    {
        $request->validate([
            'student_id'     => 'required|integer|exists:users,id',
            'amount'         => 'required|numeric|min:1',
            'payment_method' => 'required|in:cash,bank,online',
        ]);

        $wallet = $this->feeService->loadCanteenWallet(
            $request->student_id, $request->amount, $request->payment_method
        );

        return back()->with('success', 'Wallet loaded. Balance: Rs. ' . number_format($wallet->balance, 2));
    }

    public function canteenDebit(Request $request)
    {
        $request->validate([
            'student_id'  => 'required|integer|exists:users,id',
            'amount'      => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        $wallet = CanteenWallet::where('student_id', $request->student_id)->first();
        if (! $wallet || $wallet->balance < $request->amount) {
            return back()->with('error', 'Insufficient wallet balance.');
        }

        DB::transaction(function () use ($request, $wallet) {
            $wallet->decrement('balance', $request->amount);
            $wallet->increment('total_spent', $request->amount);

            CanteenTransaction::create([
                'tenant_id'        => tenant('id'),
                'student_id'       => $request->student_id,
                'wallet_id'        => $wallet->id,
                'type'             => 'debit',
                'amount'           => $request->amount,
                'balance_after'    => $wallet->fresh()->balance,
                'description'      => $request->description ?? 'Canteen purchase',
                'transaction_date' => now()->toDateString(),
                'created_by'       => Auth::id(),
            ]);
        });

        return back()->with('success', 'Deducted Rs. ' . number_format($request->amount, 2) . ' from canteen wallet.');
    }

    // ── CANTEEN FIXED CHARGE SETTINGS ────────────────────────────────────────

    /**
     * Save or update a fixed canteen charge rate for a class (or global).
     * If class_id is blank, it sets a global rate that applies to all classes
     * unless a class-specific rate exists.
     */
    public function canteenChargeSave(Request $request)
    {
        $request->validate([
            'class_id'    => 'nullable|integer|exists:classes,id',
            'amount'      => 'required|numeric|min:0.01',
            'label'       => 'required|string|max:100',
            'billing_day' => 'required|integer|min:1|max:28',
            'notes'       => 'nullable|string|max:500',
        ]);

        CanteenChargeSetting::updateOrCreate(
            ['class_id' => $request->class_id ?: null],
            [
                'amount'      => $request->amount,
                'label'       => $request->label,
                'billing_day' => $request->billing_day,
                'is_active'   => true,
                'notes'       => $request->notes,
                'created_by'  => Auth::id(),
            ]
        );

        $target = $request->class_id
            ? 'for selected class'
            : 'as global rate (applies to all classes)';

        return back()->with('success', "Canteen charge Rs. {$request->amount} saved {$target}.");
    }

    /**
     * Delete a charge setting row (used when admin wants to remove a class rate).
     */
    public function canteenChargeDelete(Request $request, int $id)
    {
        CanteenChargeSetting::findOrFail($id)->delete();
        return back()->with('success', 'Charge setting removed.');
    }

    /**
     * Generate fixed monthly canteen fee records for all enrolled students.
     *
     * Uses class-specific rate if set, falls back to global rate.
     * Skips students who already have a charge for the same due date.
     */
    public function canteenChargeGenerate(Request $request)
    {
        $request->validate([
            'month'    => 'required|date_format:Y-m',
            'due_date' => 'required|date',
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $dueDate = $request->due_date;

        // Get the canteen fee type (create if missing)
        $canteenFeeType = FeeType::firstOrCreate(
            ['name' => 'Canteen Fee', 'is_delete' => 0],
            ['amount' => 0, 'frequency' => 'monthly',
             'fee_category' => 'canteen', 'status' => 1, 'created_by' => Auth::id()]
        );

        // Get students to charge
        $students = User::where('user_type', 3)
            ->where('canteen_enrolled', true)
            ->where('is_delete', 0)
            ->when($request->class_id, fn ($q) => $q->where('class_id', $request->class_id))
            ->with('myClass')
            ->get();

        $assigned = 0;
        $skipped  = 0;

        foreach ($students as $student) {
            // Get rate for this student's class
            $chargeSetting = CanteenChargeSetting::getRateForClass($student->class_id);

            if (! $chargeSetting || $chargeSetting->amount <= 0) {
                $skipped++;
                continue; // No rate configured for this class
            }

            // Skip if already generated for this student + due date
            $exists = StudentFee::where('student_id', $student->id)
                ->where('fee_type_id', $canteenFeeType->id)
                ->where('due_date', $dueDate)
                ->where('is_delete', 0)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            StudentFee::create([
                'student_id'   => $student->id,
                'class_id'     => $student->class_id,
                'fee_type_id'  => $canteenFeeType->id,
                'amount'       => $chargeSetting->amount,
                'final_amount' => $chargeSetting->amount,
                'due_date'     => $dueDate,
                'paid_amount'  => 0,
                'status'       => 'pending',
                'created_by'   => Auth::id(),
            ]);

            $assigned++;
        }

        $msg = "Canteen fees generated: {$assigned} student(s) assigned.";
        if ($skipped > 0) $msg .= " {$skipped} skipped (already exist or no rate set).";

        return back()->with('success', $msg);
    }
}
