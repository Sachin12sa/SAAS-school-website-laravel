<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * AI Copilot — conversational assistant for school admins (Max plan).
 *
 * The copilot gets a rich school context snapshot on every turn so it can
 * answer data-aware questions without storing history server-side.
 * Conversation history is kept in the PHP session (10 turns max) and sent
 * with each request as the multi-turn conversation context.
 *
 * Users can choose which AI model to use (Gemini, Groq, OpenAI, Claude)
 * directly from the chat UI — the selected provider is stored per-session.
 *
 * Routes:
 *   GET  admin/ai/copilot          → index()   — show chat page
 *   POST admin/ai/copilot/ask      → ask()     — send message, get reply (JSON)
 *   POST admin/ai/copilot/clear    → clear()   — clear session history
 */
class AiCopilotController extends Controller
{
    private const SESSION_KEY      = 'ai_copilot_history';
    private const SESSION_PROVIDER = 'ai_copilot_provider';
    private const MAX_TURNS        = 10;

    /**
     * Available models for the copilot selector.
     * Each entry: [label, sub-label, provider slug, badge style]
     */
    public const MODELS = [
        'gemini' => [
            'label'    => 'Gemini 2.5 Flash',
            'sub'      => 'Google · Free tier',
            'provider' => 'gemini',
            'badge'    => 'gemini',
        ],
        'groq' => [
            'label'    => 'Llama 3.3 70B',
            'sub'      => 'Groq · Always free',
            'provider' => 'groq',
            'badge'    => 'groq',
        ],
        'openai' => [
            'label'    => 'GPT-4o Mini',
            'sub'      => 'OpenAI · Paid',
            'provider' => 'openai',
            'badge'    => 'openai',
        ],
        'claude' => [
            'label'    => 'Claude Haiku',
            'sub'      => 'Anthropic · Paid',
            'provider' => 'claude',
            'badge'    => 'claude',
        ],
    ];

    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── Show chat page ────────────────────────────────────────────────────────

    public function index()
    {
        $history         = Session::get(self::SESSION_KEY, []);
        $selectedProvider = Session::get(self::SESSION_PROVIDER, 'gemini');
        $models          = self::MODELS;

        return view('tenant.sms.admin.ai.copilot', compact('history', 'selectedProvider', 'models'));
    }

    // ── Handle a user message ─────────────────────────────────────────────────

    public function ask(Request $request)
    {
        $request->validate([
            'message'  => ['required', 'string', 'min:2', 'max:1000'],
            'provider' => ['nullable', 'string', 'in:gemini,groq,openai,claude'],
        ]);

        $history      = Session::get(self::SESSION_KEY, []);
        $userMsg      = trim($request->input('message'));
        $providerSlug = $request->input('provider')
                        ?? Session::get(self::SESSION_PROVIDER, 'gemini');

        // Persist provider choice so the UI stays selected on reload.
        Session::put(self::SESSION_PROVIDER, $providerSlug);

        // Build school context snapshot for the system prompt.
        $context  = $this->buildContext();
        $messages = $this->buildMessages($context, $history, $userMsg);

        $response = $this->aiService->chat(
            featureKey:    AIFeatures::COPILOT,
            messages:      $messages,
            maxTokens:     600,
            temperature:   0.6,
            userId:        Auth::id(),
            forceProvider: $providerSlug,
        );

        if (! $response->success) {
            return response()->json([
                'success' => false,
                'error'   => 'AI copilot error: ' . $response->error,
            ], 500);
        }

        $assistantReply = $response->content;

        // Append to history and trim to MAX_TURNS.
        $history[] = ['role' => 'user',      'content' => $userMsg];
        $history[] = ['role' => 'assistant', 'content' => $assistantReply];

        if (count($history) > self::MAX_TURNS * 2) {
            $history = array_slice($history, -self::MAX_TURNS * 2);
        }

        Session::put(self::SESSION_KEY, $history);

        return response()->json([
            'success'  => true,
            'reply'    => $assistantReply,
            'provider' => $response->provider,
            'model'    => $response->model,
        ]);
    }

    // ── Clear conversation ────────────────────────────────────────────────────

    public function clear()
    {
        Session::forget(self::SESSION_KEY);
        return redirect()->route('admin.ai.copilot')->with('info', 'Conversation cleared.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** Build a compact school context snapshot to inject into system prompt. */
    private function buildContext(): array
    {
        $today = now()->toDateString();

        $totalStudents = User::where('user_type', 3)->count();
        $totalStaff    = User::where('user_type', 2)->count();

        $todayAtt = StudentAttendanceModel::where('attendance_date', $today)
            ->selectRaw('COUNT(*) AS total, SUM(attendance_type = 1) AS present, SUM(attendance_type = 2) AS absent')
            ->first();

        $attRate = ($todayAtt?->total ?? 0) > 0
            ? round(($todayAtt->present / $todayAtt->total) * 100, 1)
            : null;

        $outstandingFees = StudentFee::where('is_delete', 0)
            ->whereIn('status', ['pending', 'partial'])
            ->sum(DB::raw('final_amount - COALESCE(paid_amount,0)'));

        $overdueCount = StudentFee::where('is_delete', 0)
            ->where('due_date', '<', $today)
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        $currency = SiteSetting::get('currency', 'NPR');

        return [
            'school_name'      => SiteSetting::get('school_name', 'the school'),
            'today'            => now()->format('d M Y'),
            'total_students'   => $totalStudents,
            'total_staff'      => $totalStaff,
            'today_att_rate'   => $attRate,
            'today_present'    => (int) ($todayAtt?->present ?? 0),
            'today_absent'     => (int) ($todayAtt?->absent  ?? 0),
            'outstanding_fees' => round((float) $outstandingFees, 2),
            'overdue_count'    => $overdueCount,
            'currency'         => $currency,
        ];
    }

    /** Build the multi-turn messages array for the AI provider. */
    private function buildMessages(array $ctx, array $history, string $userMsg): array
    {
        $attNote = $ctx['today_att_rate'] !== null
            ? "Today's attendance: {$ctx['today_att_rate']}% ({$ctx['today_present']} present, {$ctx['today_absent']} absent)"
            : "Today's attendance: not recorded yet";

        $systemContent = <<<PROMPT
        You are the AI Copilot for {$ctx['school_name']}.
        Today is {$ctx['today']}.

        School data snapshot:
        - Total students: {$ctx['total_students']}
        - Total staff/teachers: {$ctx['total_staff']}
        - {$attNote}
        - Outstanding fees: {$ctx['currency']} {$ctx['outstanding_fees']} ({$ctx['overdue_count']} overdue records)

        You help the school principal and admin staff make decisions.
        Answer questions about school operations, attendance, fees, and student management.
        Be concise, direct, and practical. If you don't have enough data to answer precisely, say so.
        Do NOT make up student names, specific numbers, or data not in the snapshot above.
        PROMPT;

        $messages = [['role' => 'system', 'content' => $systemContent]];

        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $userMsg];

        return $messages;
    }
}
