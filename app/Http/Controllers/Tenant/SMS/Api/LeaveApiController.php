<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\StaffLeaveApplication;
use App\Models\StaffLeaveCategory;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/leave
     * List authenticated user's leave applications with category name, paginated 15.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $leaves = StaffLeaveApplication::with('category')
                ->where('employee_id', $user->id)
                ->orderByDesc('created_at')
                ->paginate(15);

            $data = $leaves->through(function ($leave) {
                return [
                    'id'            => $leave->id,
                    'category_id'   => $leave->staff_leave_category_id,
                    'category_name' => $leave->category?->name ?? null,
                    'start_date'    => $leave->start_date?->format('Y-m-d'),
                    'end_date'      => $leave->end_date?->format('Y-m-d'),
                    'days'          => $leave->days,
                    'reason'        => $leave->reason,
                    'status'        => $leave->status,
                    'comments'      => $leave->comments,
                    'created_at'    => $leave->created_at?->format('d M Y'),
                ];
            });

            return $this->paginated($data);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch leave applications: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/v1/leave/apply
     * Apply for leave on behalf of the authenticated user.
     */
    public function apply(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'category_id' => ['required', 'integer'],
                'start_date'  => ['required', 'date'],
                'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
                'reason'      => ['required', 'string', 'max:500'],
                'days'        => ['nullable', 'integer', 'min:1'],
            ]);

            $startDate = Carbon::parse($validated['start_date']);
            $endDate   = Carbon::parse($validated['end_date']);
            $days      = $validated['days'] ?? $startDate->diffInDays($endDate) + 1;

            $leave = StaffLeaveApplication::create([
                'tenant_id'               => tenant('id'),
                'employee_id'             => $user->id,
                'staff_leave_category_id' => $validated['category_id'],
                'start_date'              => $validated['start_date'],
                'end_date'                => $validated['end_date'],
                'days'                    => $days,
                'reason'                  => $validated['reason'],
                'status'                  => 'pending',
                'created_by'              => $user->id,
            ]);

            return $this->success([
                'id'     => $leave->id,
                'status' => $leave->status,
                'days'   => $leave->days,
            ], 'Leave application submitted successfully.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error($e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->error('Failed to submit leave application: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/leave/pending
     * Admin/Principal only — list all pending leave applications across all staff.
     */
    public function pending(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised.', 403);
            }

            $leaves = StaffLeaveApplication::with(['category', 'employee'])
                ->where('status', 'pending')
                ->orderByDesc('created_at')
                ->paginate(20);

            $data = $leaves->through(fn ($leave) => [
                'id'            => $leave->id,
                'employee_id'   => $leave->employee_id,
                'employee_name' => trim(($leave->employee?->name ?? '') . ' ' . ($leave->employee?->last_name ?? '')),
                'category_name' => $leave->category?->name ?? null,
                'start_date'    => $leave->start_date?->format('Y-m-d'),
                'end_date'      => $leave->end_date?->format('Y-m-d'),
                'days'          => $leave->days,
                'reason'        => $leave->reason,
                // Normalise DB value 'accepted' → 'approved' for API consumers
                'status'        => $leave->status === 'accepted' ? 'approved' : $leave->status,
                'applied_on'    => $leave->created_at?->format('d M Y'),
            ]);

            return $this->paginated($data);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch pending leaves: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/v1/leave/{id}/status
     * Admin/Principal — approve or reject a leave application.
     * Body: { "status": "approved"|"rejected", "comments": "optional" }
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();
            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised.', 403);
            }

            $validated = $request->validate([
                'status'   => ['required', 'in:approved,rejected'],
                'comments' => ['nullable', 'string', 'max:500'],
            ]);

            $leave = StaffLeaveApplication::findOrFail($id);

            // DB ENUM is ('pending','accepted','rejected') — not 'approved'.
            // We map 'approved' → 'accepted' so the API surface stays clean.
            $dbStatus = $validated['status'] === 'approved' ? 'accepted' : $validated['status'];

            $leave->update([
                'status'   => $dbStatus,
                'comments' => $validated['comments'] ?? null,
            ]);

            // Return 'approved' back to the client (not 'accepted')
            $apiStatus = $leave->status === 'accepted' ? 'approved' : $leave->status;

            return $this->success([
                'id'     => $leave->id,
                'status' => $apiStatus,
            ], 'Leave application ' . $validated['status'] . ' successfully.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error($e->errors(), 422);
        } catch (\Throwable $e) {
            return $this->error('Failed to update leave status: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/leave/categories
     * List all leave categories for the tenant.
     */
    public function categories(Request $request): JsonResponse
    {
        try {
            $categories = StaffLeaveCategory::orderBy('name')->get(['id', 'name', 'days', 'status']);

            return $this->success($categories->map(fn ($c) => [
                'id'     => $c->id,
                'name'   => $c->name,
                'days'   => $c->days,
                'status' => $c->status,
            ]));
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch leave categories: ' . $e->getMessage(), 500);
        }
    }
}
