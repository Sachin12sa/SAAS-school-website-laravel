<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/features
 *
 * Returns which plan features are enabled for this tenant.
 * The mobile app uses this response to show/hide tabs and screens.
 *
 * Also returns per-user role so the app can gate role-specific features
 * (e.g. leave approval shown only to admin, payslip shown only to staff).
 */
class FeaturesApiController extends Controller
{
    use ApiResponse;

    /** All features the mobile app knows about, keyed by slug. */
    private const MOBILE_FEATURES = [
        'leave_management',
        'library',
        'fee_management',
        'qr_attendance',
        'hostel',
        'transport',
        'payroll',
        'exam_results',
        'homework',
        'notices',
        'timetable',
        'calendar',
        'student_portal',
        'parent_portal',
    ];

    public function index(Request $request): JsonResponse
    {
        $tenant = tenant();

        // Build feature map: feature_slug => true/false
        $features = [];
        foreach (self::MOBILE_FEATURES as $slug) {
            $features[$slug] = $tenant
                ? $tenant->hasFeature($slug)
                : true; // if no tenant context (shouldn't happen), default open
        }

        // Per-user role capabilities (what this specific user can do in the app)
        $user = $request->user();
        $capabilities = $this->userCapabilities($user);

        return $this->success([
            'features'     => $features,
            'capabilities' => $capabilities,
            'plan_name'    => $tenant?->plan?->name ?? 'Free',
        ]);
    }

    private function userCapabilities(object $user): array
    {
        $type = (int) $user->user_type;
        $designation = $user->designation ?? '';

        return [
            // Tabs visibility
            'can_view_attendance'  => true,
            'can_view_fees'        => in_array($type, [1, 3, 4, 5]),
            'can_view_results'     => in_array($type, [1, 3, 4]),
            'can_view_homework'    => in_array($type, [1, 2, 3, 4]),
            'can_view_timetable'   => in_array($type, [1, 2, 3, 4]),
            'can_view_notices'     => true,
            'can_view_payslip'     => in_array($type, [1, 2]) && $type !== 1
                                     || in_array($designation, ['teacher', 'librarian', 'general_staff', 'accountant', 'receptionist']),
            'can_view_leave'       => in_array($type, [2]) || in_array($designation, ['teacher', 'librarian', 'general_staff', 'accountant', 'receptionist']),
            'can_view_library'     => in_array($type, [1, 2, 3]) || $designation === 'librarian',

            // Actions
            'can_mark_attendance'  => in_array($type, [1, 2]),
            'can_approve_leave'    => $type === 1 || in_array($designation, ['principal', 'vice_principal']),
            'can_collect_fees'     => $type === 1 || $type === 5,
            'can_manage_library'   => $type === 1 || $designation === 'librarian',

            // Identity
            'user_type'   => $type,
            'designation' => $designation,
        ];
    }
}
