<?php

namespace App\Http\Controllers\Tenant\SMS;

use App\Http\Controllers\Controller;
use App\Models\AiKnowledgeEntry;
use App\Models\AiUsageLog;
use App\Services\AI\AIFeatures;
use App\Services\AI\ShiksharaContextBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * Shikshara Bot — unified floating AI assistant for all user roles.
 *
 * Available to: Admin (1), Teacher (2), Student (3), Parent (4), Staff (5,6)
 *
 * ── Answering strategy ────────────────────────────────────────────────────────
 *
 *  1. KB fast-path (FREE — no counter decrement):
 *     Before calling Groq, scan all active KB entries for the tenant.
 *     If the user's question closely matches a KB entry title (keyword overlap ≥ 60%),
 *     return the KB content directly — no Groq call, no daily limit consumed.
 *     The admin wrote that answer specifically for users; it's a FAQ lookup, not AI.
 *
 *  2. Groq AI (counts as 1 message):
 *     For anything the KB can't answer, call Groq with role-scoped live context.
 *
 * ── Daily message limits (Groq calls only) ───────────────────────────────────
 *   Admin   → 50 messages / day
 *   Teacher → 30 messages / day
 *   Student → 15 messages / day
 *   Parent  → 10 messages / day
 *   Staff   → 10 messages / day
 *
 * History: last 6 turns per user, stored in PHP session.
 *
 * Routes:
 *   POST /ai/shikshara/ask   → ask()
 */
class ShiksharaController extends Controller
{
    private const MAX_TURNS = 6;

    /**
     * Plan column that stores the daily AI limit for each user_type.
     * user_type → plan column name
     */
    private const ROLE_LIMIT_COLUMN = [
        1 => 'admin_limit',    // Admin
        2 => 'teacher_limit',  // Teacher
        3 => 'student_limit',  // Student
        4 => 'parents_limit',  // Parent
        5 => 'staff_limit',    // Accountant
        6 => 'staff_limit',    // Librarian
    ];

    // Words ignored during KB keyword matching
    private const STOP_WORDS = [
        'what', 'whats', 'is', 'the', 'a', 'an', 'how', 'when', 'where', 'who',
        'why', 'does', 'do', 'are', 'can', 'i', 'my', 'our', 'your', 'in', 'of',
        'for', 'to', 'and', 'or', 'about', 'tell', 'me', 'us', 'please', 'give',
        'show', 'any', 'there', 'their', 'this', 'that', 'it', 'its', 'be', 'was',
        'were', 'will', 'would', 'could', 'should', 'have', 'has', 'had', 'not',
        'from', 'at', 'by', 'with', 'on', 'which', 'all', 'get', 'much',
    ];

    public function ask(Request $request)
    {
        $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
        ]);

        $user    = Auth::user();
        $message = trim($request->input('message'));

        // ── Rate limit (only checked for Groq path) ───────────────────────────
        // KB fast-path checks are free; we do the rate-limit check lazily below.

        // ── Load session history ──────────────────────────────────────────────
        $historyKey = 'shikshara_history_' . $user->id;
        $history    = Session::get($historyKey, []);

        // ── KB fast-path ──────────────────────────────────────────────────────
        $kbEntry = $this->findKbMatch($message);

        if ($kbEntry) {
            return $this->respondFromKb($kbEntry, $message, $history, $historyKey, $user);
        }

        // ── Rate limit (Groq path) ────────────────────────────────────────────
        $limitCheck = $this->checkRateLimit($user);
        if (! $limitCheck['ok']) {
            return response()->json([
                'success' => false,
                'error'   => $limitCheck['message'],
            ], 429);
        }

        // ── Build context + messages ──────────────────────────────────────────
        try {
            $builder      = new ShiksharaContextBuilder($user);
            $systemPrompt = $builder->buildSystemPrompt();
        } catch (\Throwable $e) {
            Log::warning('Shikshara: context build failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            $systemPrompt = 'You are Shikshara, a helpful AI assistant for this school. Answer questions politely and concisely.';
        }

        $messages   = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        // ── Call Groq directly (free — bypasses plan/consent guards) ─────────
        // Use the plan's ai_max_tokens so larger plans get richer, longer reports.
        // Admin gets the full plan limit; other roles get half (they need shorter answers).
        $plan      = tenant()->planModel();
        $planLimit = (int) ($plan?->ai_max_tokens ?? 500);
        $maxTokens = ((int) $user->user_type === 1) ? $planLimit : (int) max(300, $planLimit / 2);

        // AgentRunner lets the model call tools (authorized + audited per call via
        // AiToolRegistry) before answering, falling back to a plain answer when no
        // tool is needed. Admins (user_type 1) may also propose WRITE actions in
        // chat — those become approval drafts, never inline mutations. Everyone
        // else is strictly read-only.
        $allowWrites = (int) $user->user_type === 1;
        $startNs = hrtime(true);
        $result  = app(\App\Services\AI\AgentRunner::class)->run(
            $messages,
            $user,
            AIFeatures::DEFAULT_MODELS['groq'],
            $maxTokens,
            0.5,
            $allowWrites,
        );
        $durationMs = (int) ((hrtime(true) - $startNs) / 1_000_000);

        if (! $result['success']) {
            Log::warning('Shikshara: AI call failed', [
                'user_id' => $user->id,
                'error'   => $result['error'] ?? 'unknown',
            ]);

            // Log failures so Super Admin can track error rates per school.
            try {
                AiUsageLog::create([
                    'feature_key'    => 'shikshara_bot',
                    'user_id'        => $user->id,
                    'provider'       => 'groq',
                    'model'          => AIFeatures::DEFAULT_MODELS['groq'],
                    'input_tokens'   => 0,
                    'output_tokens'  => 0,
                    'total_tokens'   => 0,
                    'estimated_cost' => 0.0,
                    'credits_used'   => 0,
                    'quality_tier'   => 'standard',
                    'duration_ms'    => $durationMs,
                    'status'         => 'failed',
                    'error_message'  => $result['error'] ?? null,
                    'created_at'     => now(),
                ]);
            } catch (\Throwable) {}

            return response()->json([
                'success' => false,
                'error'   => "Sorry, I'm having trouble right now. Please try again in a moment.",
            ], 422);
        }

        // ── Log to ai_usage_logs (Super Admin analytics) ──────────────────────
        try {
            AiUsageLog::create([
                'feature_key'    => 'shikshara_bot',
                'user_id'        => $user->id,
                'provider'       => 'groq',
                'model'          => $result['model'],
                'input_tokens'   => $result['promptTokens'],
                'output_tokens'  => $result['completionTokens'],
                'total_tokens'   => $result['promptTokens'] + $result['completionTokens'],
                'estimated_cost' => 0.0,
                'credits_used'   => 1,
                'quality_tier'   => 'standard',
                'duration_ms'    => $durationMs,
                'status'         => 'success',
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            // Never fail the user-facing request because of a logging error.
            Log::warning('Shikshara: failed to write usage log', ['error' => $e->getMessage()]);
        }

        // ── Update history ────────────────────────────────────────────────────
        $history[] = ['role' => 'user',      'content' => $message];
        $history[] = ['role' => 'assistant', 'content' => $result['content']];

        if (count($history) > self::MAX_TURNS * 2) {
            $history = array_slice($history, -self::MAX_TURNS * 2);
        }

        Session::put($historyKey, $history);

        // ── Increment daily counter (Groq calls only) ─────────────────────────
        $this->incrementRateLimit($user);

        $limit        = $this->dailyLimit($user);
        $usedNow      = (int) Session::get($this->rateLimitKey($user), 0);
        $messagesLeft = max(0, $limit - $usedNow);

        return response()->json([
            'success'        => true,
            'reply'          => $result['content'],
            'source'         => 'ai',
            'messages_left'  => $messagesLeft,
            'messages_limit' => $limit,
        ]);
    }

    // ── KB fast-path ──────────────────────────────────────────────────────────

    /**
     * Build a response directly from a matched KB entry — no Groq, no counter.
     */
    private function respondFromKb(
        AiKnowledgeEntry $entry,
        string $message,
        array $history,
        string $historyKey,
        mixed $user,
    ) {
        $categoryLabel = AiKnowledgeEntry::CATEGORIES[$entry->category] ?? ucfirst($entry->category);
        $reply = $entry->content;

        // Append KB turn to history (so follow-up questions have context)
        $history[] = ['role' => 'user',      'content' => $message];
        $history[] = ['role' => 'assistant', 'content' => $reply];

        if (count($history) > self::MAX_TURNS * 2) {
            $history = array_slice($history, -self::MAX_TURNS * 2);
        }

        Session::put($historyKey, $history);

        // Return current counter unchanged — KB answers are free
        $limit        = $this->dailyLimit($user);
        $used         = (int) Session::get($this->rateLimitKey($user), 0);
        $messagesLeft = max(0, $limit - $used);

        return response()->json([
            'success'        => true,
            'reply'          => $reply,
            'source'         => 'kb',
            'kb_title'       => $entry->title,
            'kb_category'    => $categoryLabel,
            'messages_left'  => $messagesLeft,   // unchanged
            'messages_limit' => $limit,
        ]);
    }

    /**
     * Find the best-matching active KB entry for this question.
     *
     * Strategy: keyword overlap between the user's message and each KB title.
     * Match threshold: at least 60% of the title's significant words must
     * appear in the user's message.
     *
     * This is intentionally simple (no vectors, no embeddings) — it works
     * well for FAQ-style titles like "Fee Payment Policy" or "Attendance Rules".
     *
     * Returns null when no entry passes the threshold.
     */
    private function findKbMatch(string $message): ?AiKnowledgeEntry
    {
        try {
            $entries = AiKnowledgeEntry::active()
                ->select(['id', 'title', 'category', 'content'])
                ->get();

            if ($entries->isEmpty()) {
                return null;
            }

            $msgWords = $this->significantWords($message);
            if (empty($msgWords)) {
                return null;
            }

            $best      = null;
            $bestScore = 0.0;

            foreach ($entries as $entry) {
                $titleWords = $this->significantWords($entry->title);
                if (empty($titleWords)) {
                    continue;
                }

                // Score = fraction of title words found in the message
                $overlap = count(array_intersect($msgWords, $titleWords));
                $score   = $overlap / count($titleWords);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best      = $entry;
                }
            }

            // 60% of the title's keywords must match
            return $bestScore >= 0.60 ? $best : null;

        } catch (\Throwable $e) {
            Log::warning('Shikshara: KB match scan failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Normalise a string into a unique array of significant lowercase words.
     * Strips punctuation, removes stop words, and deduplicates.
     */
    private function significantWords(string $text): array
    {
        $text  = strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $text));
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        $words = array_filter(
            $words,
            fn ($w) => strlen($w) > 2 && ! in_array($w, self::STOP_WORDS, true)
        );

        return array_values(array_unique($words));
    }

    // ── Rate limiting ─────────────────────────────────────────────────────────

    /**
     * Return the daily Shikshara message limit for this user's role.
     *
     * Reads the plan's per-role column:
     *   admin_limit   → Admin (type 1)
     *   teacher_limit → Teacher (type 2)
     *   student_limit → Student (type 3)
     *   parents_limit → Parent (type 4)
     *   staff_limit   → Accountant (type 5) + Librarian (type 6)
     *
     * 0 = completely disabled — checkRateLimit() blocks immediately.
     */
    private function dailyLimit(mixed $user): int
    {
        $plan = tenant()->planModel();

        if ($plan === null) {
            return 5; // No plan at all — minimal fallback
        }

        $type   = (int) $user->user_type;
        $column = self::ROLE_LIMIT_COLUMN[$type] ?? 'staff_limit';

        return (int) ($plan->$column ?? 0);
    }

    /**
     * @return array{ok: bool, message: string}
     *
     * Counter is stored in the PHP Session (keyed by user + date) so it
     * persists across page refreshes regardless of the CACHE_STORE driver.
     * A new date in the key naturally resets the counter at midnight.
     */
    private function checkRateLimit(mixed $user): array
    {
        $limit = $this->dailyLimit($user);

        // 0 = disabled for this plan
        if ($limit === 0) {
            return [
                'ok'      => false,
                'message' => 'Shikshara AI is not available on your current plan. Please contact your admin.',
            ];
        }

        $used = (int) Session::get($this->rateLimitKey($user), 0);

        if ($used >= $limit) {
            $type      = (int) $user->user_type;
            $roleLabel = match ($type) {
                1 => 'Admins',
                2 => 'Teachers',
                3 => 'Students',
                4 => 'Parents',
                default => 'Staff',
            };

            return [
                'ok'      => false,
                'message' => "{$roleLabel} can send up to {$limit} messages per day. Your limit resets at midnight.",
            ];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Increment the daily counter in the PHP Session.
     * Session driver is file/redis — both persist across page refreshes.
     */
    private function incrementRateLimit(mixed $user): void
    {
        $key = $this->rateLimitKey($user);
        Session::put($key, (int) Session::get($key, 0) + 1);
    }

    /**
     * Session key for the daily counter.
     * Date is embedded so the count naturally resets when the calendar day changes.
     */
    private function rateLimitKey(mixed $user): string
    {
        return 'shikshara_rl_' . tenant('id') . '_' . $user->id . '_' . now()->toDateString();
    }
}
