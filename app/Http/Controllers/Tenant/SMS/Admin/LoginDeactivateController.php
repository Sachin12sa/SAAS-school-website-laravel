<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * LoginDeactivateController
 *
 * Allows school admins to enable / disable login access for:
 *   - Students  (user_type = 3)
 *   - Parents   (user_type = 4)
 *   - Employees (user_type = 1 | 2 — Admins, Employees)
 *
 * Access control is done via the User model's `status` column:
 *   1 = active (can log in)
 *   0 = deactivated (login blocked via LoginController check)
 *
 * Rule 3 (Thin Controllers): heavy lifting delegated to the model query.
 * Rule 2 (Smart Components): uses the shared login_deactivate.blade.php view.
 */
class LoginDeactivateController extends Controller
{
    // ── Students ─────────────────────────────────────────────────────────────────
    public function students()
    {
        $users = User::where('user_type', 3)
            ->orderBy('name')
            ->paginate(25);

        return view('tenant.sms.admin.login_deactivate', [
            'title'     => 'Student Login Access',
            'userType'  => 'students',
            'users'     => $users,
            'showClass' => true,
            'showRole'  => false,
        ]);
    }

    // ── Parents ───────────────────────────────────────────────────────────────────
    public function parents()
    {
        $users = User::where('user_type', 4)
            ->orderBy('name')
            ->paginate(25);

        return view('tenant.sms.admin.login_deactivate', [
            'title'     => 'Parent Login Access',
            'userType'  => 'parents',
            'users'     => $users,
            'showClass' => false,
            'showRole'  => false,
        ]);
    }

    // ── Employees (Admin + Employee) ──────────────────────
    public function employees()
    {
        $users = User::whereIn('user_type', [1, 2])
            ->orderBy('user_type')
            ->orderBy('name')
            ->paginate(50);

        return view('tenant.sms.admin.login_deactivate', [
            'title'     => 'Employee Login Access',
            'userType'  => 'employees',
            'users'     => $users,
            'showClass' => false,
            'showRole'  => true,
        ]);
    }

    // ── AJAX: Toggle single user ──────────────────────────────────────────────────
    public function toggle(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'status'  => ['required', 'in:0,1'],
        ]);

        /** @var User $user */
        $user = User::findOrFail($request->user_id);

        // Safety: admin cannot deactivate themselves
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot deactivate your own account.',
            ], 403);
        }

        $user->update(['status' => (int) $request->status]);

        return response()->json([
            'success' => true,
            'status'  => $user->status,
            'message' => $user->status
                ? "Login access granted for {$user->name}."
                : "Login access revoked for {$user->name}.",
        ]);
    }

    // ── AJAX: Bulk toggle ─────────────────────────────────────────────────────────
    public function toggleBulk(Request $request): JsonResponse
    {
        $request->validate([
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'status'     => ['required', 'in:0,1'],
        ]);

        $ids = collect($request->user_ids)
            ->reject(fn ($id) => $id === auth()->id()) // protect self
            ->values()
            ->toArray();

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No valid users to update.'], 422);
        }

        User::whereIn('id', $ids)->update(['status' => (int) $request->status]);

        $label = $request->status ? 'activated' : 'deactivated';

        return response()->json([
            'success' => true,
            'message' => count($ids) . " user(s) {$label} successfully.",
        ]);
    }
}
