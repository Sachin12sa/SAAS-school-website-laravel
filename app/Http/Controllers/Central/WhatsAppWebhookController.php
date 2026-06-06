<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp Webhook Controller (central domain).
 *
 * Handles Meta's two-step webhook handshake + incoming message delivery.
 *
 * Routes (web.php, no auth, no CSRF):
 *   GET  /whatsapp/webhook  → verify()   (Meta subscription verification)
 *   POST /whatsapp/webhook  → receive()  (incoming message events)
 *
 * Meta setup:
 *   1. School admin stores their Phone Number ID + Access Token in Settings → WhatsApp
 *   2. School admin registers this webhook URL in Meta Developer Console
 *   3. Meta verifies via GET challenge, then POSTs messages
 *
 * Security: X-Hub-Signature-256 HMAC verification on every POST.
 * The app secret is stored per-tenant in site_settings.whatsapp_app_secret.
 */
class WhatsAppWebhookController extends Controller
{
    public function __construct(
        private readonly WhatsAppBotService $bot,
    ) {}

    // ── GET: Meta webhook verification ───────────────────────────────────────

    /**
     * Meta calls this GET when you first register the webhook URL.
     * We verify the token matches the one stored for the tenant, then echo the challenge.
     *
     * Query params: hub.mode, hub.challenge, hub.verify_token
     */
    public function verify(Request $request)
    {
        $mode       = $request->query('hub_mode');
        $challenge  = $request->query('hub_challenge');
        $token      = $request->query('hub_verify_token');

        if ($mode === 'subscribe' && $this->isValidVerifyToken($token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    // ── POST: Incoming message events ─────────────────────────────────────────

    public function receive(Request $request)
    {
        // Always return 200 immediately — Meta retries on non-200 responses
        // causing duplicate message delivery. We process asynchronously.
        $payload   = $request->all();
        $signature = $request->header('X-Hub-Signature-256', '');

        // Verify HMAC signature
        if (! $this->verifySignature($request->getContent(), $signature)) {
            Log::warning('WhatsAppWebhook: invalid signature');
            return response('OK', 200); // Still 200 to prevent Meta retries
        }

        try {
            $this->bot->receive($payload);
        } catch (\Throwable $e) {
            Log::error('WhatsAppWebhook: processing error', ['error' => $e->getMessage()]);
        }

        return response('OK', 200);
    }

    // ── Private ───────────────────────────────────────────────────────────────

    /**
     * Check if the verify_token matches any tenant's stored token.
     * Allows a single webhook URL to serve multiple tenants.
     */
    private function isValidVerifyToken(string $token): bool
    {
        if (empty($token)) {
            return false;
        }

        // Check across all tenants' site_settings
        return DB::table('site_settings')
            ->where('key', 'whatsapp_verify_token')
            ->where('value', $token)
            ->exists();
    }

    /**
     * Verify the X-Hub-Signature-256 header using the tenant's app secret.
     *
     * Since we don't know the tenant at this point, we try all configured app secrets.
     * In practice each webhook URL is unique per Meta app, so only one matches.
     */
    private function verifySignature(string $body, string $signature): bool
    {
        if (empty($signature)) {
            // In production, a missing signature header must be rejected.
            // In local/staging environments we allow through so Postman/ngrok testing works.
            if (app()->environment('production')) {
                return false;
            }
            return true;
        }

        if (! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        $received = substr($signature, 7);

        // Try each tenant's app secret
        $secrets = DB::table('site_settings')
            ->where('key', 'whatsapp_app_secret')
            ->whereNotNull('value')
            ->pluck('value');

        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $body, $secret);
            if (hash_equals($expected, $received)) {
                return true;
            }
        }

        return false;
    }
}
