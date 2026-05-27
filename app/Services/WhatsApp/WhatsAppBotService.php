<?php

namespace App\Services\WhatsApp;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\AI\AIFeatures;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\ShiksharaContextBuilder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp Bot Service — Shikshara AI on WhatsApp.
 *
 * Flow:
 *   1. WhatsAppWebhookController::receive() calls receive($payload)
 *   2. Extract phone number ID + caller phone from Meta payload
 *   3. identifyTenant(phoneNumberId) — loop active tenants, check site_settings
 *   4. Initialize tenancy for matched tenant
 *   5. identifyParent(phone) — find linked parent user
 *   6. Load/create WhatsappSession for this phone
 *   7. Build context via ShiksharaContextBuilder (parent role)
 *   8. GroqProvider::chat() → reply
 *   9. Save history to session
 *  10. sendReply() via Meta Graph API
 *
 * Admin connects their WhatsApp Business account from Settings → WhatsApp Integration:
 *   site_settings: whatsapp_phone_number_id, whatsapp_access_token, whatsapp_verify_token
 */
class WhatsAppBotService
{
    /** Max message turns kept in session history (each turn = 1 message). */
    private const MAX_HISTORY_TURNS = 12; // 6 exchanges

    /** Meta Graph API base URL. */
    private const META_API = 'https://graph.facebook.com/v19.0';

    public function __construct(
        private readonly GroqProvider $groq,
    ) {}

    // ── Public entry point ────────────────────────────────────────────────────

    /**
     * Process an incoming WhatsApp message payload from Meta.
     *
     * @param  array  $payload  Decoded JSON body from the webhook POST
     */
    public function receive(array $payload): void
    {
        try {
            // Extract the message parts we need from Meta's nested payload
            $entry   = $payload['entry'][0] ?? null;
            $changes = $entry['changes'][0] ?? null;
            $value   = $changes['value'] ?? null;

            if (! $value || ! isset($value['messages'])) {
                return; // Not a message event (status update, etc.)
            }

            $msg            = $value['messages'][0] ?? null;
            $phoneNumberId  = $value['metadata']['phone_number_id'] ?? null;
            $callerPhone    = $msg['from'] ?? null;
            $text           = $msg['text']['body'] ?? null;

            if (! $msg || ! $phoneNumberId || ! $callerPhone || ! $text) {
                return;
            }

            // Only handle text messages
            if (($msg['type'] ?? '') !== 'text') {
                return;
            }

            // Find the tenant that owns this phone number ID
            $tenantId = $this->identifyTenant($phoneNumberId);
            if (! $tenantId) {
                Log::warning('WhatsAppBot: No tenant found for phone_number_id', ['id' => $phoneNumberId]);
                return;
            }

            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                return;
            }

            tenancy()->initialize($tenant);

            try {
                $this->processMessage($callerPhone, $text, $phoneNumberId);
            } finally {
                tenancy()->end();
            }
        } catch (\Throwable $e) {
            Log::error('WhatsAppBot: receive() error', ['error' => $e->getMessage()]);
        }
    }

    // ── Private methods ───────────────────────────────────────────────────────

    /**
     * Find the tenant whose WhatsApp Phone Number ID matches.
     * Queries site_settings across all active tenants.
     *
     * Returns the tenant ID string, or null if not found.
     */
    private function identifyTenant(string $phoneNumberId): ?string
    {
        // We need to query across all tenants without being inside one
        // Use raw DB query on the tenant-scoped site_settings table
        $row = \Illuminate\Support\Facades\DB::table('site_settings')
            ->where('key', 'whatsapp_phone_number_id')
            ->where('value', $phoneNumberId)
            ->first();

        return $row?->tenant_id ?? null;
    }

    /**
     * Process a WhatsApp text message for the currently initialized tenant.
     */
    private function processMessage(string $callerPhone, string $text, string $phoneNumberId): void
    {
        // Find linked parent (or use generic context)
        $parent = User::where('user_type', 4)
            ->where('is_delete', 0)
            ->where('mobile_number', $callerPhone)
            ->first();

        // Load or create session
        $session = WhatsappSession::firstOrCreate(
            [
                'tenant_id'    => tenant('id'),
                'phone_number' => $callerPhone,
            ],
            [
                'parent_id'       => $parent?->id,
                'history'         => [],
                'last_message_at' => now(),
            ]
        );

        // Link parent if discovered now
        if (! $session->parent_id && $parent) {
            $session->update(['parent_id' => $parent->id]);
        }

        // Build conversation context
        $history = $session->history ?? [];

        if ($parent) {
            $builder       = new ShiksharaContextBuilder($parent);
            $systemPrompt  = $builder->buildSystemPrompt();
        } else {
            $schoolName   = SiteSetting::get('school_name', 'the school');
            $systemPrompt = <<<PROMPT
            You are Shikshara, the AI assistant for {$schoolName}, replying via WhatsApp.
            You are talking to a parent or guardian. Be helpful, polite, and concise.
            Today is {$this->today()}.
            Answer questions about the school honestly. If you don't know, say so.
            Keep replies under 200 words for readability on mobile.
            PROMPT;
        }

        // Build messages array: system + history + current user message
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $turn) {
            $messages[] = $turn;
        }

        $messages[] = ['role' => 'user', 'content' => $text];

        // Call Groq
        $reply = $this->callGroq($messages);

        // Persist history
        $session->appendTurn('user', $text, self::MAX_HISTORY_TURNS);
        $session->appendTurn('assistant', $reply, self::MAX_HISTORY_TURNS);
        $session->last_message_at = now();
        $session->save();

        // Send reply via Meta
        $accessToken = SiteSetting::get('whatsapp_access_token', '');
        if ($accessToken) {
            $this->sendReply($callerPhone, $reply, $accessToken, $phoneNumberId);
        }
    }

    /**
     * Call Groq with the conversation and return the reply text.
     */
    private function callGroq(array $messages): string
    {
        try {
            $response = $this->groq->chat(
                messages:    $messages,
                model:       AIFeatures::DEFAULT_MODELS['groq'],
                maxTokens:   300,
                temperature: 0.5,
            );

            if ($response->success && ! empty(trim($response->content))) {
                return trim($response->content);
            }
        } catch (\Throwable $e) {
            Log::warning('WhatsAppBot: Groq call failed', ['error' => $e->getMessage()]);
        }

        return "Sorry, I couldn't process your request right now. Please try again later or contact the school directly.";
    }

    /**
     * Send a text reply via the Meta WhatsApp Business API.
     */
    private function sendReply(string $to, string $message, string $accessToken, string $phoneNumberId): void
    {
        try {
            $response = Http::timeout(10)
                ->withToken($accessToken)
                ->post(self::META_API . "/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to'                => $to,
                    'type'              => 'text',
                    'text'              => ['body' => $message],
                ]);

            if ($response->failed()) {
                Log::warning('WhatsAppBot: sendReply failed', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('WhatsAppBot: sendReply exception', ['error' => $e->getMessage()]);
        }
    }

    private function today(): string
    {
        return now()->format('d M Y');
    }
}
