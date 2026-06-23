<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/staff
     * Admin / Principal: list all employees (user_type = 2).
     * Supports ?q=name&designation=teacher&page=1&per_page=100
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised to view staff list.', 403);
            }

            $perPage = min((int) $request->get('per_page', 100), 500);
            $q           = $request->get('q');
            $designation = $request->get('designation');

            $query = User::select(
                        'id', 'name', 'last_name', 'email', 'mobile_number',
                        'staff_role', 'department_id', 'profile_pic',
                        'joining_date', 'status', 'user_type'
                    )
                ->where('user_type', 2)
                ->where('is_delete', 0)
                ->when($q, fn ($q2) => $q2->where(function ($w) use ($q) {
                    $w->where('name',  'like', "%{$q}%")
                      ->orWhere('last_name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
                }))
                ->when($designation, fn ($q2) => $q2->where('staff_role', $designation))
                ->orderByDesc('id');

            $staff = $query->paginate($perPage);

            return $this->success([
                'staff'        => StaffResource::collection($staff->getCollection()),
                'total'        => $staff->total(),
                'current_page' => $staff->currentPage(),
                'last_page'    => $staff->lastPage(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('StaffApiController::index error', [
                'exception' => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);
            return $this->error('Failed to fetch staff: ' . $e->getMessage(), 500);
        }
    }
}
