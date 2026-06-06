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
    private const MAX_HISTORY_TURNS = 16; // 8 exchanges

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
        // Respect the school's AI consent setting.
        // If the admin has not given consent, we still save the message but do not
        // call any AI API. A polite fallback is sent instead.
        if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
            $session = WhatsappSession::firstOrCreate(
                ['tenant_id' => tenant('id'), 'phone_number' => $callerPhone],
                ['history' => [], 'last_message_at' => now()]
            );
            $session->appendTurn('user', $text, self::MAX_HISTORY_TURNS);
            $session->last_message_at = now();
            $session->save();

            $school   = SiteSetting::get('school_name', 'the school');
            $fallback = "Thank you for messaging {$school}. Our automated assistant is currently unavailable. Please contact the school office directly for assistance.";
            $accessToken = SiteSetting::get('whatsapp_access_token', '');
            if ($accessToken) {
                self::sendMessage($callerPhone, $fallback, $accessToken, $phoneNumberId);
            }
            return;
        }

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

        // If an admin has taken over this conversation, stay silent
        if ($session->is_bot_paused) {
            // Still save the incoming message so admin can see it
            $session->appendTurn('user', $text, self::MAX_HISTORY_TURNS);
            $session->last_message_at = now();
            $session->save();
            Log::info('WhatsAppBot: bot paused for session, skipping auto-reply', [
                'session_id'       => $session->id,
                'bot_paused_until' => $session->bot_paused_until,
            ]);
            return;
        }

        // Build conversation context
        $history = $session->history ?? [];

        if ($parent) {
            $builder      = new ShiksharaContextBuilder($parent);
            $systemPrompt = $builder->buildSystemPrompt();
        } else {
            $schoolName   = SiteSetting::get('school_name', 'the school');
            $systemPrompt = <<<PROMPT
            You are Shikshara, the AI assistant for {$schoolName}, replying via WhatsApp.
            You are talking to a parent or guardian who has not yet linked their account.
            Today is {$this->today()}.
            Be helpful, warm, and concise. Answer general school questions.
            If they ask about specific student data (fees, attendance, results), ask them to
            contact the school office or link their account in the school app.
            Keep replies under 200 words for WhatsApp readability.
            Auto-detect language from the parent's message. Reply in the same language
            (Nepali, Hindi, or English).
            PROMPT;
        }

        // Build messages array: system + history + current user message
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $turn) {
            $messages[] = $turn;
        }

        $messages[] = ['role' => 'user', 'content' => $text];

        // Keyword shortcuts — instant structured responses without AI
        $quickReply = $this->tryKeywordShortcut($text, $parent);
        if ($quickReply !== null) {
            $session->appendTurn('user', $text, self::MAX_HISTORY_TURNS);
            $session->appendTurn('assistant', $quickReply, self::MAX_HISTORY_TURNS);
            $session->last_message_at = now();
            $session->save();

            $accessToken = SiteSetting::get('whatsapp_access_token', '');
            if ($accessToken) {
                $this->sendReply($callerPhone, $quickReply, $accessToken, $phoneNumberId);
            }
            return;
        }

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
     * Handle keyword shortcuts — return instant structured reply without calling AI.
     * Supports: FEE, ATTENDANCE, RESULT, HELP, and Nepali/Hindi equivalents.
     * Returns null when no shortcut matched (falls through to Groq).
     */
    private function tryKeywordShortcut(string $text, ?User $parent): ?string
    {
        $cmd = strtoupper(trim($text));

        // HELP / सहायता / मदद
        if (in_array($cmd, ['HELP', 'HI', 'HELLO', 'सहायता', 'मदद', 'नमस्ते'], true)) {
            $school = SiteSetting::get('school_name', 'the school');
            return "👋 Welcome to {$school} on WhatsApp!\n\n"
                . "You can ask me anything or use these quick commands:\n\n"
                . "📋 *FEE* — Check your child's fee status\n"
                . "📅 *ATTENDANCE* — Today's attendance\n"
                . "📊 *RESULT* — Latest exam results\n\n"
                . "Or just type your question in English, Nepali, or Hindi. 😊";
        }

        if ($parent === null) {
            return null; // No linked parent — let Groq handle naturally
        }

        // FEE — show outstanding fees for all children
        if (in_array($cmd, ['FEE', 'FEES', 'शुल्क', 'फी'], true)) {
            try {
                $children = $parent->students ?? collect();
                if ($children->isEmpty()) {
                    return "No students linked to your account. Please contact the school office.";
                }
                $currency = SiteSetting::get('currency', 'NPR');
                $lines = ["💰 *Fee Status*\n"];
                foreach ($children as $child) {
                    $pending = \App\Models\StudentFee::where('student_id', $child->id)
                        ->where('is_delete', 0)
                        ->whereIn('status', ['pending', 'partial'])
                        ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) as total, MIN(due_date) as due')
                        ->first();
                    if ($pending && $pending->total > 0) {
                        $lines[] = "👤 {$child->name}: {$currency} " . number_format($pending->total, 2)
                            . " pending (due: {$pending->due})";
                    } else {
                        $lines[] = "👤 {$child->name}: ✅ No pending fees";
                    }
                }
                return implode("\n", $lines);
            } catch (\Throwable) {}
        }

        // ATTENDANCE — today's attendance for all children
        if (in_array($cmd, ['ATTENDANCE', 'ATT', 'उपस्थिति', 'हाजिरी'], true)) {
            try {
                $children = $parent->students ?? collect();
                if ($children->isEmpty()) {
                    return "No students linked to your account. Please contact the school office.";
                }
                $today  = now()->toDateString();
                $labels = [1 => '✅ Present', 2 => '❌ Absent', 3 => '🕐 Late', 4 => '📋 On Leave'];
                $lines  = ["📅 *Attendance — " . now()->format('d M Y') . "*\n"];
                foreach ($children as $child) {
                    $att = \App\Models\StudentAttendanceModel::where('student_id', $child->id)
                        ->where('attendance_date', $today)->first();
                    $status = $att ? ($labels[$att->attendance_type] ?? 'Recorded') : '⏳ Not recorded yet';
                    $lines[] = "👤 {$child->name}: {$status}";
                }
                return implode("\n", $lines);
            } catch (\Throwable) {}
        }

        // RESULT — latest exam results for all children
        if (in_array($cmd, ['RESULT', 'RESULTS', 'MARKS', 'MARK', 'परिणाम', 'अंक'], true)) {
            try {
                $children = $parent->students ?? collect();
                if ($children->isEmpty()) {
                    return "No students linked to your account. Please contact the school office.";
                }
                $lines = ["📊 *Exam Results*\n"];
                foreach ($children as $child) {
                    // Get the most recent exam marks for this student
                    $marks = \App\Models\StudentMark::where('student_id', $child->id)
                        ->with('exam')
                        ->orderByDesc('created_at')
                        ->limit(5)
                        ->get();

                    if ($marks->isEmpty()) {
                        $lines[] = "👤 {$child->name}: No results available yet";
                    } else {
                        $lines[] = "👤 *{$child->name}*";
                        foreach ($marks as $mark) {
                            $examName = $mark->exam?->name ?? 'Exam';
                            $obtained = $mark->obtained_marks ?? 0;
                            $total    = $mark->total_marks ?? 100;
                            $pct      = $total > 0 ? round($obtained / $total * 100, 1) : 0;
                            $grade    = match(true) {
                                $pct >= 90 => '⭐ A+',
                                $pct >= 80 => '✅ A',
                                $pct >= 70 => '✅ B',
                                $pct >= 60 => '🟡 C',
                                $pct >= 50 => '🟠 D',
                                default    => '❌ F',
                            };
                            $lines[] = "  · {$examName}: {$obtained}/{$total} ({$pct}%) {$grade}";
                        }
                    }
                }
                return implode("\n", $lines);
            } catch (\Throwable) {}
        }

        return null; // No shortcut matched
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
                maxTokens:   500,      // increased from 300 — richer answers
                temperature: 0.4,      // slightly lower — more factual
            );

            if ($response->success && ! empty(trim($response->content))) {
                return trim($response->content);
            }
        } catch (\Throwable $e) {
            Log::warning('WhatsAppBot: Groq call failed', ['error' => $e->getMessage()]);
        }

        return "Sorry, I couldn't process your request right now. Please try again or contact the school directly.";
    }

    /**
     * Public static helper — send a text message via Meta WhatsApp API.
     * Used by both the bot (internally) and the admin reply controller.
     */
    public static function sendMessage(string $to, string $message, string $accessToken, string $phoneNumberId): bool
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
                Log::warning('WhatsAppBot: sendMessage failed', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsAppBot: sendMessage exception', ['error' => $e->getMessage()]);
            return false;
        }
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
