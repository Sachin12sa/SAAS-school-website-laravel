<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedDraft;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\Insights\AttendanceInsightData;
use App\Services\AI\Insights\FeeInsightData;
use App\Services\AI\Insights\ExamInsightData;
use App\Services\AI\Insights\RiskAnalysisData;
use App\Services\AI\Prompts\AttendanceInsightPrompt;
use App\Services\AI\Prompts\FeeInsightPrompt;
use App\Services\AI\Prompts\ExamInsightPrompt;
use App\Services\AI\Prompts\RiskAnalysisPrompt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AI Data Insight controller — shared controller for all three insight types.
 *
 * Insight types and their feature keys:
 *   attendance  →  ai_attendance_insight
 *   fee         →  ai_fee_insight
 *   exam        →  ai_exam_insight
 *
 * Flow (simpler than generators — no draft approve/reject):
 *   1. GET  ai-insight/{type}         → show()     — display page + cached insight
 *   2. POST ai-insight/{type}         → generate() — collect stats, call AI, store & redirect
 *   3. POST ai-insight/{type}/discard → discard()  — clear cached insight
 *
 * Insights are cached in ai_generated_drafts (status=published) and expire
 * after CACHE_HOURS. A stale badge is shown on the page when the cached result
 * is older than that but not yet refreshed.
 *
 * Middleware on routes: check_feature:ai_<type>_insight, ai.consent
 */
class AiInsightController extends Controller
{
    /** How many hours before an insight is considered stale. */
    private const CACHE_HOURS = 6;

    /** Map: type slug → [feature_key, data_class, prompt_class, title, back_route] */
    private const TYPE_CONFIG = [
        'attendance' => [
            'feature'      => AIFeatures::ATTENDANCE_INSIGHT,
            'data_class'   => AttendanceInsightData::class,
            'prompt_class' => AttendanceInsightPrompt::class,
            'title'        => 'Attendance Insight',
            'subtitle'     => 'AI analysis of student attendance trends, absenteeism, and at-risk students.',
            'icon'         => 'bi-calendar-check',
            'show_route'   => 'admin.attendance.ai-insight',
            'back_route'   => 'admin.attendance.dashboard',
            'back_label'   => 'Attendance Dashboard',
            'generate_route'=> 'admin.attendance.ai-insight.generate',
            'discard_route' => 'admin.attendance.ai-insight.discard',
            'sections'     => ['📊 Overview', '⚠️ Concerns', '📅 Patterns', '👥 At-Risk Students', '💡 Recommendations'],
        ],
        'fee' => [
            'feature'      => AIFeatures::FEE_INSIGHT,
            'data_class'   => FeeInsightData::class,
            'prompt_class' => FeeInsightPrompt::class,
            'title'        => 'Fee Collection Insight',
            'subtitle'     => 'AI analysis of fee collection rates, overdue payments, and defaulters.',
            'icon'         => 'bi-cash-coin',
            'show_route'   => 'admin.fee.ai-insight',
            'back_route'   => 'admin.fee.report',
            'back_label'   => 'Fee Reports',
            'generate_route'=> 'admin.fee.ai-insight.generate',
            'discard_route' => 'admin.fee.ai-insight.discard',
            'sections'     => ['💰 Collection Summary', '⚠️ Overdue & Risk', '📈 Month-on-Month', '🏫 Class Breakdown', '💡 Recommendations'],
        ],
        'exam' => [
            'feature'      => AIFeatures::EXAM_INSIGHT,
            'data_class'   => ExamInsightData::class,
            'prompt_class' => ExamInsightPrompt::class,
            'title'        => 'Exam Performance Insight',
            'subtitle'     => 'AI analysis of exam results, top performers, and at-risk students.',
            'icon'         => 'bi-mortarboard',
            'show_route'   => 'admin.examination.ai-insight',
            'back_route'   => 'admin.examination.marks-register',
            'back_label'   => 'Marks Register',
            'generate_route'=> 'admin.examination.ai-insight.generate',
            'discard_route' => 'admin.examination.ai-insight.discard',
            'sections'     => ['📝 Exam Summary', '📊 Performance Overview', '🏆 Top Performers', '⚠️ At-Risk Students', '💡 Recommendations'],
        ],
        'risk' => [
            'feature'      => AIFeatures::RISK_ANALYSIS,
            'data_class'   => RiskAnalysisData::class,
            'prompt_class' => RiskAnalysisPrompt::class,
            'title'        => 'Risk Analysis',
            'subtitle'     => 'Early-warning report covering student dropout, fee defaults, and staff absence signals.',
            'icon'         => 'bi-shield-exclamation',
            'show_route'   => 'admin.ai.risk-analysis',
            'back_route'   => 'admin.attendance.dashboard',
            'back_label'   => 'Attendance Dashboard',
            'generate_route'=> 'admin.ai.risk-analysis.generate',
            'discard_route' => 'admin.ai.risk-analysis.discard',
            'sections'     => ['🚨 Critical Alerts', '📉 Dropout Risk', '💸 Fee Default Risk', '👔 Staff Signals', '🛡️ Action Plan'],
        ],
    ];

    public function __construct(
        private readonly AIService $aiService,
    ) {}

    // ── 1. Show page with cached insight ─────────────────────────────────────

    public function show(string $type)
    {
        $config = $this->resolveConfig($type);

        // Load the most recent insight for this type (tenant-wide, any user).
        $insight = AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('feature_key', $config['feature'])
            ->where('status', 'published')
            ->latest()
            ->first();

        $isStale = $insight
            && $insight->created_at->diffInHours(now()) >= self::CACHE_HOURS;

        // Parse the stored content into sections for the view.
        $sections = $insight
            ? $this->parseSections($insight->generated_content, $config['sections'])
            : [];

        return view('tenant.sms.admin.ai.insight', compact(
            'type', 'config', 'insight', 'isStale', 'sections'
        ));
    }

    // ── 2. Generate new insight ───────────────────────────────────────────────

    public function generate(string $type)
    {
        $config = $this->resolveConfig($type);

        // Collect real DB stats.
        $stats = ($config['data_class'])::collect();

        // Check for empty data.
        if (isset($stats['has_data']) && $stats['has_data'] === false) {
            return redirect()
                ->route($config['show_route'])
                ->with('error', 'No data available yet. Add some records first.');
        }

        // Expire any previous insight drafts for this type.
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('feature_key', $config['feature'])
            ->where('status', 'published')
            ->update(['status' => 'expired']);

        $promptInstance = new ($config['prompt_class'])();

        ['response' => $response] = $this->aiService->generateAndSaveDraft(
            featureKey:    $config['feature'],
            prompt:        $promptInstance,
            context:       ['stats' => $stats],
            draftType:     'insight',
            title:         $config['title'] . ' — ' . now()->format('d M Y H:i'),
            promptContext: ['stats_snapshot' => $stats],
            userId:        Auth::id(),
        );

        if (! $response->success) {
            return redirect()
                ->route($config['show_route'])
                ->with('error', 'AI analysis failed: ' . $response->error);
        }

        // Mark as published immediately (no approve step for insights).
        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('feature_key', $config['feature'])
            ->whereIn('status', ['pending', 'generating'])
            ->latest()
            ->first()
            ?->update([
                'status'      => 'published',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

        return redirect()
            ->route($config['show_route'])
            ->with('ai_success', '✓ AI analysis complete. Insight updated.');
    }

    // ── 3. Discard cached insight ─────────────────────────────────────────────

    public function discard(string $type)
    {
        $config = $this->resolveConfig($type);

        AiGeneratedDraft::where('tenant_id', tenant('id'))
            ->where('feature_key', $config['feature'])
            ->where('status', 'published')
            ->update(['status' => 'expired']);

        return redirect()
            ->route($config['show_route'])
            ->with('info', 'Insight cleared.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** Resolve and validate the type slug. Aborts 404 for unknown types. */
    private function resolveConfig(string $type): array
    {
        abort_unless(array_key_exists($type, self::TYPE_CONFIG), 404, "Unknown insight type: {$type}");
        return self::TYPE_CONFIG[$type];
    }

    /**
     * Parse the AI's plain-text response into an associative array of sections.
     * Sections are delimited by the emoji headers defined in TYPE_CONFIG['sections'].
     *
     * Returns: ['📊 Overview' => 'text...', '⚠️ Concerns' => 'text...', ...]
     */
    private function parseSections(string $content, array $headers): array
    {
        $result = [];
        $lines  = explode("\n", $content);
        $current = null;
        $buffer  = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Check if this line is one of our section headers.
            $matched = false;
            foreach ($headers as $header) {
                // Normalise: compare trimmed line to header (ignore trailing colon)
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

        // Flush last section.
        if ($current !== null) {
            $result[$current] = trim(implode("\n", $buffer));
        }

        // If parsing failed entirely, fall back to showing full text under first header.
        if (empty($result) && ! empty($headers)) {
            $result[$headers[0]] = trim($content);
        }

        return $result;
    }
}
