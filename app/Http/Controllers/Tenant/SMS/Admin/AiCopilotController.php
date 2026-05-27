<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModelPolicy;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\AI\AiCreditService;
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
 * Uses a Virtual Credit System — schools pick a quality tier,
 * the policy engine routes to the right provider behind the scenes.
 *
 * Routes:
 *   GET  admin/ai/copilot          → index()   — show chat page
 *   POST admin/ai/copilot/ask      → ask()     — send message (JSON)
 *   POST admin/ai/copilot/clear    → clear()   — clear session history
 *   GET  admin/ai/copilot/usage    → usage()   — credit snapshot (JSON)
 */
class AiCopilotController extends Controller
{
    private const SESSION_KEY  = 'ai_copilot_history';
    private const SESSION_TIER = 'ai_copilot_tier';
    private const MAX_TURNS    = 10;

    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── Show chat page ────────────────────────────────────────────────────────

    public function index()
    {
        $history      = Session::get(self::SESSION_KEY, []);
        $selectedTier = Session::get(self::SESSION_TIER, 'standard');
        $tiers        = AIFeatures::QUALITY_TIERS;

        // Enrich tiers with live policy data (credit weights from DB)
        $policies = AiModelPolicy::allCached()->keyBy('quality_tier');
        foreach ($tiers as $key => &$tier) {
            $policy              = $policies->get($key);
            $tier['credit_cost'] = $policy?->credit_weight ?? $tier['credit_cost'];
            $tier['available']   = $policy ? $policy->enabled : false;
        }
        unset($tier);

        // Credit snapshot for initial page render
        $tenantId   = tenant('id');
        $planSlug   = tenant('plan') ?? 'free';
        $snapshot   = AiCreditService::usageSnapshot($tenantId, $planSlug);
        $planBudget = AiCreditService::dailyBudget($planSlug);

        return view('tenant.sms.admin.ai.copilot', compact(
            'history', 'selectedTier', 'tiers', 'snapshot', 'planBudget'
        ));
    }

    // ── Handle a user message ─────────────────────────────────────────────────

    public function ask(Request $request)
    {
        $request->validate([
            'message'      => ['required', 'string', 'min:2', 'max:1000'],
            'quality_tier' => ['nullable', 'string', 'in:standard,enhanced,premium'],
        ]);

        $history     = Session::get(self::SESSION_KEY, []);
        $userMsg     = trim($request->input('message'));
        $qualityTier = $request->input('quality_tier')
                       ?? Session::get(self::SESSION_TIER, 'standard');

        Session::put(self::SESSION_TIER, $qualityTier);

        $context  = $this->buildContext();
        $messages = $this->buildMessages($context, $history, $userMsg);

        $response = $this->aiService->chat(
            featureKey:  AIFeatures::COPILOT,
            messages:    $messages,
            maxTokens:   600,
            temperature: 0.6,
            userId:      Auth::id(),
            qualityTier: $qualityTier,
        );

        if (! $response->success) {
            return response()->json([
                'success' => false,
                'error'   => $response->error,
            ], 422);
        }

        // Append to history, trim to MAX_TURNS
        $history[] = ['role' => 'user',      'content' => $userMsg];
        $history[] = ['role' => 'assistant', 'content' => $response->content];

        if (count($history) > self::MAX_TURNS * 2) {
            $history = array_slice($history, -self::MAX_TURNS * 2);
        }

        Session::put(self::SESSION_KEY, $history);

        // Return updated usage snapshot
        $tenantId = tenant('id');
        $planSlug = tenant('plan') ?? 'free';
        $usage    = AiCreditService::usageSnapshot($tenantId, $planSlug);

        return response()->json([
            'success'      => true,
            'reply'        => $response->content,
            'quality_tier' => $qualityTier,
            'usage'        => $usage,
        ]);
    }

    // ── Credit usage snapshot ─────────────────────────────────────────────────

    public function usage()
    {
        $tenantId = tenant('id');
        $planSlug = tenant('plan') ?? 'free';

        $snapshot = AiCreditService::usageSnapshot($tenantId, $planSlug);

        $policies   = AiModelPolicy::allCached();
        $tierStatus = [];
        foreach (['standard', 'enhanced', 'premium'] as $tier) {
            $policy = $policies->where('quality_tier', $tier)->where('enabled', true)->first();
            $tierStatus[$tier] = [
                'available'     => (bool) $policy,
                'credit_weight' => $policy?->credit_weight ?? 1,
            ];
        }

        return response()->json([
            'success'      => true,
            'usage'        => $snapshot,
            'tiers'        => $tierStatus,
            'plan'         => $planSlug,
            'daily_budget' => AiCreditService::dailyBudget($planSlug),
        ]);
    }

    // ── Clear conversation ────────────────────────────────────────────────────

    public function clear()
    {
        Session::forget(self::SESSION_KEY);
        return redirect()->route('admin.ai.copilot')->with('info', 'Conversation cleared.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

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
