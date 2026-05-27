<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushSubscriptionController extends Controller
{
    /**
     * POST /admin/push/subscribe
     * Called by the Service Worker registration JS when a user grants permission.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint'                  => ['required', 'string', 'max:500'],
            'keys.p256dh'               => ['required', 'string'],
            'keys.auth'                 => ['required', 'string'],
        ]);

        PushSubscription::upsertForUser(
            user:       Auth::user(),
            endpoint:   $validated['endpoint'],
            publicKey:  $validated['keys']['p256dh'],
            authToken:  $validated['keys']['auth'],
            userAgent:  $request->userAgent(),
        );

        return response()->json(['status' => 'subscribed']);
    }

    /**
     * POST /admin/push/unsubscribe
     * Called when the user revokes push permission or logs out.
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
        ]);

        PushSubscription::where('user_id', Auth::id())
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json(['status' => 'unsubscribed']);
    }

    /**
     * GET /admin/push/vapid-key
     * Returns the VAPID public key needed by the browser to subscribe.
     */
    public function vapidKey(): JsonResponse
    {
        return response()->json([
            'public_key' => config('services.webpush.public_key'),
        ]);
    }
}
