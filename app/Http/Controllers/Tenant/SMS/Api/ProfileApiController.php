<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/profile
     */
    public function show(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    /**
     * POST /api/v1/profile/update
     * Allows updating safe profile fields only — mobile number, address.
     * Password changes must go through /auth/change-password.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'mobile_number'   => ['nullable', 'string', 'max:20'],
            'current_address' => ['nullable', 'string', 'max:500'],
            'facebook'        => ['nullable', 'url', 'max:255'],
            'twitter'         => ['nullable', 'url', 'max:255'],
            'linkedin'        => ['nullable', 'url', 'max:255'],
        ]);

        $user = $request->user();

        $user->update($request->only([
            'mobile_number',
            'current_address',
            'facebook',
            'twitter',
            'linkedin',
        ]));

        return $this->success(new UserResource($user->fresh()), 'Profile updated successfully.');
    }
}
