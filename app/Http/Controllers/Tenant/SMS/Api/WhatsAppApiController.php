<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsAppSessionResource;
use App\Models\WhatsappSession;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobile WhatsApp Bot API.
 *
 * Allows parents to view their WhatsApp bot conversation history
 * from within the Shikshara app (read-only — messages are sent
 * via WhatsApp itself, not through this API).
 *
 * Access: parents only (user_type = 4).
 * Session is matched by the parent's mobile_number.
 *
 * Endpoints:
 *   GET /api/v1/whatsapp/session       — get my session + conversation history
 *   GET /api/v1/whatsapp/connected     — check if my phone is linked
 */
class WhatsAppApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/whatsapp/session
     *
     * Returns the WhatsApp conversation for the authenticated parent.
     * Matched by mobile_number — if no session found, returns empty state.
     */
    public function session(): JsonResponse
    {
        $user = Auth::user();

        // Only parents have WhatsApp bot sessions
        if ((int) $user->user_type !== 4) {
            return $this->error('WhatsApp bot is for parents only.', 403);
        }

        $phone   = $user->mobile_number ?? null;
        $session = $phone
            ? WhatsappSession::where('phone_number', $phone)->first()
            : null;

        if (! $session) {
            return $this->success([
                'connected'    => false,
                'phone_number' => $phone,
                'messages'     => [],
                'message'      => 'No WhatsApp conversation found. '
                    . 'Message the school WhatsApp number to start a conversation.',
            ]);
        }

        return $this->success(new WhatsAppSessionResource($session));
    }

    /**
     * GET /api/v1/whatsapp/connected
     *
     * Quick check — does this parent have an active WhatsApp session?
     */
    public function connected(): JsonResponse
    {
        $user  = Auth::user();
        $phone = $user->mobile_number ?? null;

        $connected = $phone
            && WhatsappSession::where('phone_number', $phone)->exists();

        return $this->success([
            'connected'    => $connected,
            'phone_number' => $phone,
        ]);
    }
}
