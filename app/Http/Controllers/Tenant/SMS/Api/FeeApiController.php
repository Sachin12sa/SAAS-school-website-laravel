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
            return $this->parentFees($user);
        }
        if ($type === 1 || ($type === 2 && ($user->canAccess('fee_collection') || $user->canAccess('fee_report')))) {
            return $this->adminFees($request);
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
}
