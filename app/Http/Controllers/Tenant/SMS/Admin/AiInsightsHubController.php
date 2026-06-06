<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Insights\AttendanceInsightData;
use App\Services\AI\Insights\ExamInsightData;
use App\Services\AI\Insights\FeeInsightData;
use App\Services\AI\Insights\RiskAnalysisData;
use App\Services\AI\Insights\SchoolHealthData;
use App\Services\AI\Prompts\AttendanceInsightPrompt;
use App\Services\AI\Prompts\ExamInsightPrompt;
use App\Services\AI\Prompts\FeeInsightPrompt;
use App\Services\AI\Prompts\RiskAnalysisPrompt;
use App\Services\AI\Prompts\SchoolHealthPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Insights Hub — unified dashboard showing all insight types
 * with period selection (Today / Week / Month / 6 Months / Year).
 *
 * Each card on the hub can be generated independently or via "Generate All".
 * Results are cached in ai_generated_drafts with the period stored in
 * prompt_context so each period has its own cached result.
 *
 * Routes:
 *   GET  /admin/ai/insights-hub          → index()
 *   POST /admin/ai/insights-hub/generate → generate()   (type + period in request)
 *   POST /admin/ai/insights-hub/generate-all → generateAll()  (period in request)
 */
class AiInsightsHubController extends Controller
{
    /** Valid period slugs → days to look back */
    public const PERIODS = [
        'today'    => 1,
        'week'     => 7,
        'month'    => 30,
        '6months'  => 180,
        'year'     => 365,
    ];

    /** Insight card definitions — feature key, data, prompt, title, sections */
    private const CARDS = [
        'attendance' => [
            'feature'      => AIFeatures::ATTENDANCE_INSIGHT,
            'data_class'   => AttendanceInsightData::class,
            'prompt_class' => AttendanceInsightPrompt::class,
            'title'        => 'Attendance Analysis',
            'icon'         => 'bi-calendar-check',
            'color'        => '#818cf8',
            'sections'     => ['📊 Overview', '⚠️ Concerns', '📅 Patterns', '👥 At-Risk Students', '💡 Recommendations'],
            'gate'         => 'ai_attendance_insight',
        ],
        'fee' => [
            'feature'      => AIFeatures::FEE_INSIGHT,
            'data_class'   => FeeInsightData::class,
            'prompt_class' => FeeInsightPrompt::class,
            'title'        => 'Fee Collection Status',
            'icon'         => 'bi-cash-coin',
            'color'        => '#34d399',
            'sections'     => ['💰 Collection Summary', '⚠️ Overdue & Risk', '📈 Month-on-Month', '🏫 Class Breakdown', '💡 Recommendations'],
            'gate'         => 'ai_fee_insight',
        ],
        'exam' => [
            'feature'      => AIFeatures::EXAM_INSIGHT,
            'data_class'   => ExamInsightData::class,
            'prompt_class' => ExamInsightPrompt::class,
            'title'        => 'Academic Performance',
            'icon'         => 'bi-mortarboard',
            'color'        => '#f59e0b',
            'sections'     => ['📝 Exam Summary', '📊 Performance Overview', '🏆 Top Performers', '⚠️ At-Risk Students', '💡 Recommendations'],
            'gate'         => 'ai_exam_insight',
        ],
        'risk' => [
            'feature'      => AIFeatures::RISK_ANALYSIS,
            'data_class'   => RiskAnalysisData::class,
            'prompt_class' => RiskAnalysisPrompt::class,
            'title'        => 'Risk Analysis',
            'icon'         => 'bi-shield-exclamation',
            'color'        => '#f87171',
            'sections'     => ['🚨 Critical Alerts', '📉 Dropout Risk', '💸 Fee Default Risk', '👔 Staff Signals', '🛡️ Action Plan'],
            'gate'         => 'ai_risk_analysis',
        ],
        'school_health' => [
            'feature'      => AIFeatures::SCHOOL_HEALTH,
            'data_class'   => SchoolHealthData::class,
            'prompt_class' => SchoolHealthPrompt::class,
            'title'        => 'School Health Report',
            'icon'         => 'bi-activity',
            'color'        => '#38bdf8',
            'sections'     => ['🏫 Executive Summary', '📊 Attendance Analysis', '💰 Fee Collection Status', '📚 Academic Performance', '👔 Staff & Operations', '💡 Key Recommendations'],
            'gate'         => null, // shown when any AI insight is available
        ],
    ];

    /** Stale threshold in hours — show "stale" badge after this long */
    private const STALE_HOURS = 6;

    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── Show hub ──────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $period = $this->resolvePeriod($request->query('period', 'month'));
        $days   = self::PERIODS[$period];

        // Load the most recent draft for each card type + this period
        $insights = [];
        foreach (self::CARDS as $type => $card) {
            $insights[$type] = $this->loadInsight($card['feature'], $period);
        }

        // Parse sections for each loaded insight
        $parsed = [];
        foreach ($insights as $type => $draft) {
            if ($draft) {
                $parsed[$type] = $this->parseSections(
                    $draft->generated_content,
                    self::CARDS[$type]['sections']
                );
            }
        }

        $periods = self::PERIODS;
        $cards   = self::CARDS;

        return view('tenant.sms.admin.ai.insights-hub', compact(
            'period', 'days', 'periods', 'cards', 'insights', 'parsed'
        ));
    }

    // ── Generate a single insight card ────────────────────────────────────────

    public function generate(Request $request)
    {
        $type   = $request->input('type');
        $period = $this->resolvePeriod($request->input('period', 'month'));
        $days   = self::PERIODS[$period];

        abort_unless(array_key_exists($type, self::CARDS), 422, 'Unknown insight type.');

        $card = self::CARDS[$type];

        // Collect data — SchoolHealthData takes $days; others use their defaults
        if ($type === 'school_health') {
            $stats = SchoolHealthData::collect($days);
        } else {
            $stats = ($card['data_class'])::collect();
        }

        // Expire previous drafts for this type + period combination
        $this->expireDrafts($card['feature'], $period);

        $promptInstance = new ($card['prompt_class'])();

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    $card['feature'],
            prompt:        $promptInstance,
            context:       ['stats' => $stats],
            draftType:     'insight_hub',
            title:         $card['title'] . ' — ' . $this->periodLabel($period) . ' — ' . now()->format('d M Y H:i'),
            promptContext: ['stats_snapshot' => $stats, 'period' => $period, 'days' => $days],
            userId:        Auth::id(),
        );

        if (! $response->success) {
            return redirect()
                ->route('admin.ai.insights-hub', ['period' => $period])
                ->with('error', "AI analysis failed for {$card['title']}: " . $response->error);
        }

        // Publish immediately (no approval step for insights)
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('feature_key', $card['feature'])
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first()
            ?->update([
                'status'      => 'published',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

        return redirect()
            ->route('admin.ai.insights-hub', ['period' => $period])
            ->with('ai_success', "✓ {$card['title']} generated for {$this->periodLabel($period)}.");
    }

    // ── Generate all cards in sequence ────────────────────────────────────────

    public function generateAll(Request $request)
    {
        $period    = $this->resolvePeriod($request->input('period', 'month'));
        $days      = self::PERIODS[$period];
        $generated = 0;
        $failed    = [];

        foreach (self::CARDS as $type => $card) {
            try {
                if ($type === 'school_health') {
                    $stats = SchoolHealthData::collect($days);
                } else {
                    $stats = ($card['data_class'])::collect();
                }

                $this->expireDrafts($card['feature'], $period);

                $promptInstance = new ($card['prompt_class'])();

                ['response' => $response] = $this->aiService->generateAndSaveDraft(
                    featureKey:    $card['feature'],
                    prompt:        $promptInstance,
                    context:       ['stats' => $stats],
                    draftType:     'insight_hub',
                    title:         $card['title'] . ' — ' . $this->periodLabel($period) . ' — ' . now()->format('d M Y H:i'),
                    promptContext: ['stats_snapshot' => $stats, 'period' => $period, 'days' => $days],
                    userId:        Auth::id(),
                );

                if ($response->success) {
                    AiGeneratedDraft::where('tenant_id', tenant('id'))
                        ->where('feature_key', $card['feature'])
                        ->whereIn('status', ['pending', 'generating'])
                        ->latest()
                        ->first()
                        ?->update(['status' => 'published', 'approved_by' => Auth::id(), 'approved_at' => now()]);
                    $generated++;
                } else {
                    $failed[] = $card['title'];
                }
            } catch (\Throwable $e) {
                $failed[] = $card['title'];
            }
        }

        $msg = "✓ {$generated} of " . count(self::CARDS) . " insights generated for {$this->periodLabel($period)}.";
        if ($failed) {
            $msg .= ' Failed: ' . implode(', ', $failed) . '.';
        }

        return redirect()
            ->route('admin.ai.insights-hub', ['period' => $period])
            ->with('ai_success', $msg);
    }

    // ── Discard a single insight ──────────────────────────────────────────────

    public function discard(Request $request)
    {
        $type   = $request->input('type');
        $period = $this->resolvePeriod($request->input('period', 'month'));

        abort_unless(array_key_exists($type, self::CARDS), 422, 'Unknown insight type.');

        $this->expireDrafts(self::CARDS[$type]['feature'], $period);

        return redirect()
            ->route('admin.ai.insights-hub', ['period' => $period])
            ->with('info', 'Insight cleared.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function resolvePeriod(string $raw): string
    {
        return array_key_exists($raw, self::PERIODS) ? $raw : 'month';
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'today'   => 'Today',
            'week'    => 'This Week',
            'month'   => 'This Month',
            '6months' => 'Last 6 Months',
            'year'    => 'This Year',
            default   => ucfirst($period),
        };
    }

    /**
     * Load the most recent published insight for a feature + period.
     * Looks in prompt_context JSON for the matching period slug.
     */
    private function loadInsight(string $featureKey, string $period): ?AiGeneratedDraft
    {
        return AiGeneratedDraft::where('feature_key', $featureKey)
            ->where('status', 'published')
            ->latest()
            ->get()
            ->first(fn ($d) => ($d->prompt_context['period'] ?? '') === $period);
    }

    /**
     * Mark all published drafts for this feature + period as expired.
     */
    private function expireDrafts(string $featureKey, string $period): void
    {
        AiGeneratedDraft::where('feature_key', $featureKey)
            ->where('status', 'published')
            ->get()
            ->filter(fn ($d) => ($d->prompt_context['period'] ?? '') === $period)
            ->each(fn ($d) => $d->update(['status' => 'expired']));
    }

    /**
     * Parse the AI plain-text response into section arrays.
     * Same logic as AiInsightController::parseSections().
     */
    private function parseSections(string $content, array $headers): array
    {
        $result  = [];
        $lines   = explode("\n", $content);
        $current = null;
        $buffer  = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            $matched = false;

            foreach ($headers as $header) {
                if (rtrim($trimmed, ':') === $header || $trimmed === $header) {
                    if ($current !== null) {
                        $result[$current] = trim(implode("\n", $buffer));
                    }
                    $current = $header;
                    $buffer  = [];
                    $matched = true;
                    break;
                }
            }

            if (! $matched && $current !== null) {
                $buffer[] = $line;
            }
        }

        if ($current !== null) {
            $result[$current] = trim(implode("\n", $buffer));
        }

        if (empty($result) && ! empty($headers)) {
            $result[$headers[0]] = trim($content);
        }

        return $result;
    }
}
