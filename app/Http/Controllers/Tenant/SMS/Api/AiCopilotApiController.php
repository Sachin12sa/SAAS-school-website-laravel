<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AiConversationResource;
use App\Models\AiCopilotConversation;
use App\Models\AiUsageLog;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\ShiksharaContextBuilder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Mobile AI Copilot API.
 *
 * Role-scoped: every user type (admin/teacher/student/parent) gets a
 * personalised context built by ShiksharaContextBuilder. Conversation
 * history is persisted in ai_copilot_conversations (same table as web).
 *
 * Mobile always uses "quick" mode (Groq) — fast, free, sub-second.
 * The full admin analytics copilot (with 15-module context) stays web-only.
 *
 * Endpoints:
 *   GET    /api/v1/copilot/conversations         — list my conversations
 *   POST   /api/v1/copilot/ask                   — ask (create/continue conv)
 *   DELETE /api/v1/copilot/conversations/{id}    — delete a conversation
 */
class AiCopilotApiController extends Controller
{
    use ApiResponse;

    /** Max turns kept per conversation (each turn = 1 user or assistant message). */
    private const MAX_TURNS = 20;

    /** Daily token cap for mobile Copilot (per tenant). Same as web cap. */
    private const DAILY_TOKEN_LIMIT = 50_000;

    public function __construct(private readonly AIService $aiService) {}

    // ── List conversations ────────────────────────────────────────────────────

    /**
     * GET /api/v1/copilot/conversations
     *
     * Returns the current user's conversations, newest first (max 30).
     */
    public function index(): JsonResponse
    {
        $conversations = AiCopilotConversation::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get(['id', 'title', 'message_count', 'updated_at', 'messages']);

        return $this->success(
            data: AiConversationResource::collection($conversations),
            message: 'Conversations loaded.',
        );
    }

    // ── Ask ───────────────────────────────────────────────────────────────────

    /**
     * POST /api/v1/copilot/ask
     *
     * Body:
     *   message         string (required, 2–1000 chars)
     *   conversation_id int    (optional — omit to start a new conversation)
     *
     * Returns:
     *   conversation_id, title, reply, follow_ups[], usage{}
     */
    public function ask(Request $request): JsonResponse
    {
        $request->validate([
            'message'         => ['required', 'string', 'min:2', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $user    = Auth::user();
        $userMsg = trim($request->input('message'));

        // ── Daily token cap ──────────────────────────────────────────────────
        if ($this->dailyTokensUsed() >= self::DAILY_TOKEN_LIMIT) {
            return $this->error(
                message: 'Daily Copilot limit reached. Shikshara will be back at midnight.',
                code: 429,
            );
        }

        // ── Resolve or create conversation ───────────────────────────────────
        $conversationId = $request->input('conversation_id');

        if ($conversationId) {
            $conversation = AiCopilotConversation::where('id', $conversationId)
                ->where('user_id', $user->id)
                ->first();

            if (! $conversation) {
                return $this->error(message: 'Conversation not found.', code: 404);
            }
        } else {
            $conversation = AiCopilotConversation::create([
                'tenant_id'        => tenant('id'),
                'user_id'          => $user->id,
                'title'            => 'New Conversation',
                'messages'         => [],
                'message_count'    => 0,
                'model_preference' => 'quick',
            ]);
        }

        // ── Build system prompt (role-scoped via ShiksharaContextBuilder) ────
        // Cache per (tenant + user) for 60 s to avoid repeated DB calls on rapid
        // message bursts without staling live data (attendance, fees).
        $tid           = tenant('id');
        $systemPrompt  = Cache::remember(
            "copilot_mobile_ctx_{$tid}_{$user->id}",
            60,
            fn () => $this->buildSystemPrompt($user),
        );

        // ── Assemble messages array: system + history + current ───────────────
        $history  = $conversation->getApiMessages();
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $turn) {
            $messages[] = $turn;
        }

        $messages[] = ['role' => 'user', 'content' => $userMsg];

        // ── Call Groq (quick, free, ~500ms) ──────────────────────────────────
        $response = $this->aiService->chat(
            featureKey:    AIFeatures::COPILOT,
            messages:      $messages,
            maxTokens:     700,
            temperature:   0.4,
            userId:        $user->id,
            forceProvider: 'groq',
        );

        if (! $response->success) {
            return $this->error(
                message: $response->error ?? 'AI is temporarily unavailable. Please try again.',
                code: 422,
            );
        }

        // ── Persist turns ────────────────────────────────────────────────────
        $conversation->setTitleFromMessage($userMsg);
        $conversation->appendTurn('user',      $userMsg,           self::MAX_TURNS);
        $conversation->appendTurn('assistant', $response->content, self::MAX_TURNS);
        $conversation->save();

        return $this->success([
            'conversation_id' => $conversation->id,
            'title'           => $conversation->title,
            'reply'           => $response->content,
            'follow_ups'      => $this->generateFollowUps($response->content, $userMsg),
            'usage'           => $this->usageSnapshot(),
        ]);
    }

    // ── Delete conversation ───────────────────────────────────────────────────

    /**
     * DELETE /api/v1/copilot/conversations/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $conversation = AiCopilotConversation::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $conversation->delete();

        return $this->success(message: 'Conversation deleted.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Build the system prompt for the current user's role.
     * ShiksharaContextBuilder handles all four roles natively.
     *
     * For mobile we append a short postscript reminding the AI to keep
     * replies concise — mobile screens are smaller and users are on the go.
     */
    private function buildSystemPrompt(\App\Models\User $user): string
    {
        $builder = new ShiksharaContextBuilder($user);
        $base    = $builder->buildSystemPrompt();

        return $base . "\n\n"
            . "━━━ MOBILE REPLY RULES ━━━\n"
            . "- Keep replies under 150 words — the user is on a mobile device.\n"
            . "- Use short paragraphs or numbered/emoji lists for readability.\n"
            . "- Plain text only. No markdown bold (**) or headings (##).\n"
            . "- If navigation is needed, say 'Open [Module Name] in the app menu.'";
    }

    /**
     * Generate 2–3 contextual follow-up suggestions.
     * Zero extra AI calls — pure keyword matching.
     */
    private function generateFollowUps(string $reply, string $userMsg): array
    {
        $text = strtolower($reply . ' ' . $userMsg);

        $map = [
            'attendance' => [
                'What is today\'s attendance rate?',
                'Which students are frequently absent?',
                'Show attendance for my class.',
            ],
            'fee' => [
                'Which students have pending fees?',
                'How much was collected this month?',
                'Show overdue fee records.',
            ],
            'exam' => [
                'When is the next exam?',
                'Show my recent results.',
                'Who are the top performers?',
            ],
            'homework' => [
                'What homework is due today?',
                'Show pending submissions.',
                'Which class has the most homework?',
            ],
            'notice' => [
                'Show all active notices.',
                'What was the latest announcement?',
            ],
            'result' => [
                'Show my latest results.',
                'What subjects did I score lowest in?',
                'How did the class perform overall?',
            ],
            'library' => [
                'Do I have any books issued?',
                'Are there overdue book returns?',
                'Search available books.',
            ],
            'leave' => [
                'How many leave days do I have left?',
                'What is the status of my leave application?',
                'Show approved leaves this month.',
            ],
        ];

        foreach ($map as $keyword => $suggestions) {
            if (str_contains($text, $keyword)) {
                return array_slice($suggestions, 0, 3);
            }
        }

        return [
            'What is today\'s attendance rate?',
            'Are there any fee reminders for me?',
            'Show the latest school notice.',
        ];
    }

    /**
     * Tokens used by Copilot today (mobile + web combined, same feature key).
     */
    private function dailyTokensUsed(): int
    {
        return (int) AiUsageLog::successful()
            ->where('feature_key', AIFeatures::COPILOT)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('total_tokens');
    }

    /**
     * Compact usage snapshot returned in every ask response.
     */
    private function usageSnapshot(): array
    {
        $used   = $this->dailyTokensUsed();
        $limit  = self::DAILY_TOKEN_LIMIT;
        $pct    = min(100, (int) round($used / $limit * 100));

        return [
            'daily_used'   => $used,
            'daily_limit'  => $limit,
            'daily_pct'    => $pct,
            'daily_reset'  => now()->addDay()->startOfDay()->toIso8601String(),
        ];
    }
}
