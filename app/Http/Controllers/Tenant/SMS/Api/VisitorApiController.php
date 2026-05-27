<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\ReceptionReference;
use App\Models\ReceptionVisitorLog;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitorApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/visitors
     * Today's visitor log. Admin or employee (receptionist).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        try {
            $visitors = ReceptionVisitorLog::with('purpose')
                ->whereDate('visit_date', today())
                ->orderByDesc('created_at')
                ->get();

            return $this->success([
                'visitors' => $visitors->map(fn ($v) => [
                    'id'          => $v->id,
                    'name'        => $v->name,
                    'mobile_no'   => $v->mobile_no,
                    'purpose'     => $v->purpose?->name ?? $v->note ?? '',
                    'entry_time'  => $v->entry_time,
                    'exit_time'   => $v->exit_time,
                    'status'      => $v->exit_time ? 'left' : 'inside',
                    'visit_date'  => $v->visit_date?->format('Y-m-d'),
                    'num_visitors'=> (int) ($v->number_of_visitors ?? 1),
                ]),
                'total'    => $visitors->count(),
                'inside'   => $visitors->filter(fn ($v) => ! $v->exit_time)->count(),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to load visitors: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/v1/visitors
     * Log a new visitor check-in.
     * Body: name, mobile_no?, purpose (string), num_visitors?
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'mobile_no'    => ['nullable', 'string', 'max:20'],
            'purpose'      => ['nullable', 'string', 'max:255'],
            'num_visitors' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            // Try to find or create a visiting_purpose entry for free-text purpose
            $purposeId = null;
            if (! empty($validated['purpose'])) {
                $ref = ReceptionReference::firstOrCreate(
                    ['type' => 'visiting_purpose', 'name' => $validated['purpose']],
                    ['tenant_id' => tenant('id'), 'is_active' => 1, 'created_by' => $user->id]
                );
                $purposeId = $ref->id;
            }

            $visitor = ReceptionVisitorLog::create([
                'name'                 => $validated['name'],
                'mobile_no'            => $validated['mobile_no'] ?? null,
                'visiting_purpose_id'  => $purposeId,
                'note'                 => $validated['purpose'] ?? null,
                'visit_date'           => today(),
                'entry_time'           => now()->format('H:i'),
                'number_of_visitors'   => $validated['num_visitors'] ?? 1,
                'created_by'           => $user->id,
            ]);

            return $this->success([
                'message'    => 'Visitor logged successfully.',
                'visitor_id' => $visitor->id,
                'entry_time' => $visitor->entry_time,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to log visitor: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/v1/visitors/{id}/checkout
     * Mark visitor as checked out (set exit_time).
     */
    public function checkout(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        try {
            $visitor = ReceptionVisitorLog::findOrFail($id);

            if ($visitor->exit_time) {
                return $this->error('Visitor has already checked out.', 422);
            }

            $visitor->update(['exit_time' => now()->format('H:i')]);

            return $this->success([
                'message'   => 'Visitor checked out.',
                'exit_time' => $visitor->exit_time,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to checkout visitor: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/visitors/purposes
     * Predefined visiting purposes for the dropdown.
     */
    public function purposes(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $purposes = ReceptionReference::where('type', 'visiting_purpose')
            ->where('is_active', 1)
            ->orderBy('name')
            ->pluck('name');

        return $this->success(['purposes' => $purposes]);
    }
}
