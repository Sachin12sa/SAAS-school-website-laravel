<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Admin;
use App\Models\User;
use App\Models\UserLoginLog;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/v1/auth/login
     * Accepts email address OR username. Returns Sanctum token + user data.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'login'       => ['required', 'string'],
            'password'    => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $login = trim($request->input('login'));

        // Accept email, username, OR Student ID (admission_number) — mirrors the
        // web LoginController. admission_number is unique per tenant, and the API
        // is always called on the tenant subdomain, so it resolves exactly.
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $login)->first();
        } else {
            $user = User::where('username', $login)->first()
                ?? User::where('admission_number', $login)->first();
        }

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return $this->error('These credentials do not match our records.', 401);
        }

        // Block super admin accounts from using the school API
        if ($user->email && Admin::where('email', $user->email)->exists()) {
            return $this->error('Super admin accounts cannot log in via the school API.', 403);
        }

        // Parent accounts are retired (Parent → Student merge). Families now sign
        // in with the child's Student ID and use the student account directly.
        if ((int) $user->user_type === 4) {
            return $this->error("Parent logins have moved — please sign in with your child's Student ID.", 403);
        }

        // Block inactive / soft-deleted accounts
        if ($user->status != 1 || $user->is_delete == 1) {
            return $this->error('Your account has been deactivated. Please contact your school administrator.', 403);
        }

        // Revoke any existing token for this device (prevents token accumulation)
        $user->tokens()->where('name', $request->input('device_name'))->delete();

        // Create new Sanctum token
        $token = $user->createToken($request->input('device_name'))->plainTextToken;

        // Update FCM token and last API login if provided
        $updateData = ['last_api_login_at' => now()];
        if ($request->filled('fcm_token')) {
            $updateData['fcm_token'] = $request->input('fcm_token');
        }
        $user->update($updateData);

        UserLoginLog::record($user, $request, [
            'source' => 'mobile_app',
            'device_name' => $request->input('device_name'),
        ]);

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => new UserResource($user),
        ], 'Login successful.');
    }

    /**
     * POST /api/v1/auth/logout
     * Revokes the current device token only.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logged out successfully.');
    }

    /**
     * GET /api/v1/auth/me
     * Returns the authenticated user's full profile.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    /**
     * POST /api/v1/auth/update-fcm
     * Called by the mobile app on startup to refresh the FCM push token.
     */
    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate(['fcm_token' => ['required', 'string']]);

        $request->user()->update(['fcm_token' => $request->input('fcm_token')]);

        return $this->success(null, 'FCM token updated.');
    }

    /**
     * POST /api/v1/auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', \Illuminate\Validation\Rules\Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return $this->error('Current password is incorrect.', 422);
        }

        $user->update(['password' => Hash::make($request->input('new_password')), 'must_change_password' => false]);

        // Revoke all tokens so other devices are logged out
        $user->tokens()->delete();

        return $this->success(null, 'Password changed. Please log in again on all devices.');
    }

    /**
     * POST /api/v1/auth/forgot-password
     * Sends password reset link to registered email.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink(['email' => $request->input('email')]);

        if ($status === Password::RESET_LINK_SENT) {
            return $this->success(null, 'Password reset link sent to your email.');
        }

        return $this->error('Unable to send reset link. Check the email address.', 422);
    }
}
