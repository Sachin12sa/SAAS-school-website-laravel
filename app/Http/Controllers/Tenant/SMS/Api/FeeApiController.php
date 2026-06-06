<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeResource;
use App\Models\StudentFee;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/fees
     * - Student:          their own fee records
     * - Parent:           fee records for all their children
     * - Admin/Accountant: requires ?student_id=
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $type = (int) $user->user_type;

        if ($type === 3) {
            return $this->studentFees($user->id);
        }
        if ($type === 4) {
            // With ?student_id= → single child view (same as student path)
            if ($request->filled('student_id')) {
                return $this->studentFees((int) $request->input('student_id'));
            }
            return $this->parentFees($user);
        }
        if ($type === 1 || ($type === 2 && ($user->canAccess('fee_collection') || $user->canAccess('fee_report')))) {
            // With student_id → specific student's fees; without → school-wide overview
            if ($request->filled('student_id')) {
                return $this->adminFees($request);
            }
            return $this->adminFeeOverview();
        }

        return $this->error('Fee data not available for your role.', 403);
    }

    /**
     * GET /api/v1/fees/summary
     * Quick totals: total due, total paid, overdue count.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $studentId = match ((int) $user->user_type) {
            3       => $user->id,
            default => (int) $request->input('student_id', 0),
        };

        if (! $studentId) {
            return $this->error('student_id is required.', 422);
        }

        $fees = StudentFee::where('student_id', $studentId)->where('is_delete', 0)->get();

        $totalAmount  = $fees->sum('final_amount');
        $paidAmount   = $fees->where('status', 'paid')->sum('final_amount');
        $dueAmount    = $fees->where('status', '!=', 'paid')->sum('final_amount');
        $overdueCount = $fees->where('status', '!=', 'paid')
            ->filter(fn ($f) => $f->due_date && \Carbon\Carbon::parse($f->due_date)->isPast())
            ->count();

        return $this->success([
            'student_id'     => $studentId,
            'total_amount'   => (float) $totalAmount,
            'paid_amount'    => (float) $paidAmount,
            'due_amount'     => (float) $dueAmount,
            'overdue_count'  => $overdueCount,
            'paid_count'     => $fees->where('status', 'paid')->count(),
            'pending_count'  => $fees->where('status', '!=', 'paid')->count(),
            'completion_pct' => $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 1) : 0,
        ]);
    }

    /**
     * POST /api/v1/fees/collect
     * Record a fee payment. Admin (type 1) or accountant employee (type 2).
     */
    public function collect(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized to collect fees.', 403);
        }

        $validated = $request->validate([
            'fee_id'         => ['required', 'integer'],
            'amount_paid'    => ['required', 'numeric', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'remarks'        => ['nullable', 'string', 'max:255'],
        ]);

        $fee = StudentFee::findOrFail($validated['fee_id']);

        if ($fee->status === 'paid') {
            return $this->error('This fee is already fully paid.', 422);
        }

        // BUG FIX: Use FeeService::collectPayments() which has:
        //   - DB transaction + lockForUpdate (race condition protection)
        //   - Amount cap (cannot exceed balance)
        //   - FeePayment ledger row creation
        //   - OfficeTransaction accounting entry
        try {
            $feeService = app(\App\Services\FeeService::class);
            $result = $feeService->collectPayments([
                $validated['fee_id'] => [
                    'amount'         => (float) $validated['amount_paid'],
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'transaction_id' => $validated['transaction_id'] ?? null,
                    'payment_date'   => now()->toDateString(),
                    'remarks'        => $validated['remarks'] ?? null,
                ],
            ]);

            $fee->refresh();
        } catch (\Throwable $e) {
            return $this->error('Payment failed: ' . $e->getMessage(), 500);
        }

        return $this->success([
            'message'      => 'Payment recorded successfully.',
            'fee_id'       => $fee->id,
            'amount_paid'  => (float) $validated['amount_paid'],
            'new_status'   => $fee->status,
            'total_paid'   => (float) $fee->paid_amount,
            'remaining'    => max(0.0, (float) $fee->final_amount - (float) $fee->paid_amount),
            'receipt_no'   => $result['receipt_no'] ?? null,
        ]);
    }

    // ── Private helpers ──────────────────────────────────────────────

    private function studentFees(int $studentId): JsonResponse
    {
        $fees = StudentFee::with('feeType')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->orderByDesc('due_date')
            ->get();

        return $this->success([
            'student_id' => $studentId,
            'fees'       => FeeResource::collection($fees),
        ]);
    }

    private function parentFees(object $user): JsonResponse
    {
        $children = User::getMyStudent($user->id);

        $data = $children->map(function ($child) {
            $fees = StudentFee::with('feeType')
                ->where('student_id', $child->id)
                ->where('is_delete', 0)
                ->orderByDesc('due_date')
                ->get();

            $totalDue = $fees->sum(
                fn ($f) => max(0, (float) ($f->final_amount ?? 0) - (float) ($f->paid_amount ?? 0))
            );

            return [
                'student_id'   => $child->id,
                'student_name' => trim($child->name . ' ' . ($child->last_name ?? '')),
                'class_name'   => $child->class_name ?? null,
                'total_due'    => $totalDue,
                'fees'         => FeeResource::collection($fees),
            ];
        });

        return $this->success(['children' => $data]);
    }

    private function adminFees(Request $request): JsonResponse
    {
        $request->validate(['student_id' => ['required', 'integer']]);

        $fees = StudentFee::with('feeType')
            ->where('student_id', $request->input('student_id'))
            ->where('is_delete', 0)
            ->orderByDesc('due_date')
            ->get();

        return $this->success(['fees' => FeeResource::collection($fees)]);
    }

    /**
     * School-wide fee overview — no student_id required.
     * Returns aggregate totals + overdue students for admin dashboard.
     */
    private function adminFeeOverview(): JsonResponse
    {
        try {
            $all = StudentFee::where('is_delete', 0)->get(['final_amount', 'paid_amount', 'status', 'due_date', 'student_id']);

            $totalCollected = $all->sum('paid_amount');
            $totalFinal     = $all->sum('final_amount');
            $totalPending   = max(0, $totalFinal - $totalCollected);
            $now = now()->toDateString();

            $overdueIds = $all->filter(fn ($f) =>
                in_array($f->status, ['pending', 'partial']) &&
                $f->due_date && (string) $f->due_date < $now
            )->pluck('student_id')->unique();

            $overdueCount = $overdueIds->count();

            // Recent payments — last 20 paid/partial records
            $recent = StudentFee::with('student:id,name,last_name')
                ->where('is_delete', 0)
                ->whereIn('status', ['paid', 'partial'])
                ->orderByDesc('updated_at')
                ->limit(20)
                ->get()
                ->map(fn ($f) => [
                    'student_name' => trim(($f->student?->name ?? '') . ' ' . ($f->student?->last_name ?? '')),
                    'amount'       => $f->paid_amount,
                    'status'       => $f->status,
                ]);

            // Top overdue students
            $overdueStudents = StudentFee::with('student:id,name,last_name')
                ->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->where('due_date', '<', $now)
                ->orderByDesc('final_amount')
                ->limit(15)
                ->get()
                ->map(fn ($f) => [
                    'student_id'   => $f->student_id,
                    'student_name' => trim(($f->student?->name ?? '') . ' ' . ($f->student?->last_name ?? '')),
                    'amount_due'   => max(0, $f->final_amount - $f->paid_amount),
                    'status'       => $f->status,
                ]);

            return $this->success([
                'view'            => 'dashboard',
                'total_collected' => round($totalCollected, 2),
                'total_pending'   => round($totalPending, 2),
                'overdue_count'   => $overdueCount,
                'overdue_students'=> $overdueStudents,
                'recent_payments' => $recent,
            ]);
        } catch (\Throwable $e) {
            return $this->success([
                'view'            => 'dashboard',
                'total_collected' => 0,
                'total_pending'   => 0,
                'overdue_count'   => 0,
                'overdue_students'=> [],
                'recent_payments' => [],
            ]);
        }
    }
}
