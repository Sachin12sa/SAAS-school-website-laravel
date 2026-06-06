<?php

namespace App\Services\AI;

/**
 * Single source of truth for every AI feature slug used in this application.
 *
 * These slugs appear in:
 *   - plans.features JSON  (which plan includes which AI tier)
 *   - addon_catalog.features JSON  (which add-on unlocks which features)
 *   - ai_usage_logs.feature_key  (what was called)
 *   - ai_generated_drafts.feature_key  (what generated the draft)
 *   - Route middleware: ->middleware('feature:ai_notices')
 *
 * Never hard-code a feature slug anywhere else — always reference this class.
 */
final class AIFeatures
{
    // ── Content Generators (Pro/Max plan bundle · or AI Starter add-on on lower plans) ──
    const NOTICE_GENERATOR      = 'ai_notices';
    const SMS_GENERATOR         = 'ai_sms';
    const HOMEWORK_GENERATOR    = 'ai_homework';
    const REPORT_REMARKS        = 'ai_report_remarks';
    const WEBSITE_CONTENT       = 'ai_website_content';
    const LEAVE_APPLICATION     = 'ai_leave_application';   // staff self-service

    // ── Data Insights (Pro/Max plan bundle · or AI Pro add-on on lower plans) ──
    const ATTENDANCE_INSIGHT = 'ai_attendance_insight';
    const FEE_INSIGHT        = 'ai_fee_insight';
    const EXAM_INSIGHT       = 'ai_exam_insight';

    // ── Premium AI (Max plan bundle · or AI Unlimited add-on on lower plans) ───
    const COPILOT            = 'ai_copilot';
    const RISK_ANALYSIS      = 'ai_risk_analysis';
    const KNOWLEDGE_BASE     = 'ai_knowledge_base';

    // ── AI Insights Hub (multi-period school health report) ───────────────────
    const SCHOOL_HEALTH      = 'ai_school_health';

    // ── Automation (Smart Triggers, Morning Briefing) ─────────────────────────
    const SMART_TRIGGER      = 'ai_smart_trigger';
    const MORNING_BRIEFING   = 'ai_morning_briefing';

    // ── All slugs grouped for reference ──────────────────────────────────────

    const GENERATORS = [
        self::NOTICE_GENERATOR,
        self::SMS_GENERATOR,
        self::HOMEWORK_GENERATOR,
        self::REPORT_REMARKS,
        self::WEBSITE_CONTENT,
        self::LEAVE_APPLICATION,
    ];

    const INSIGHTS = [
        self::ATTENDANCE_INSIGHT,
        self::FEE_INSIGHT,
        self::EXAM_INSIGHT,
    ];

    const PREMIUM = [
        self::COPILOT,
        self::RISK_ANALYSIS,
        self::KNOWLEDGE_BASE,
        self::SCHOOL_HEALTH,
    ];

    // Automation features run as system jobs (no user_id) — tracked separately
    const AUTOMATION = [
        self::SMART_TRIGGER,
        self::MORNING_BRIEFING,
    ];

    const ALL = [
        ...self::GENERATORS,
        ...self::INSIGHTS,
        ...self::PREMIUM,
        ...self::AUTOMATION,
    ];

    // ── Default monthly limits per plan slug ──────────────────────────────────
    //
    //  free    → 0 (no AI access at all)
    //  silver  → 200 generations / 100k tokens   (add-on required for real access)
    //  gold    → 1 000 generations / 500k tokens
    //  premium → 5 000 generations / 2M tokens
    //  pro     → 50 000 generations / 25M tokens  (AI bundled — Groq for testing)
    //  max     → unlimited (PHP_INT_MAX) — no cap
    //
    //  NOTE: Basic features on Groq skip this check entirely (isBasic + groq = free).
    //  These limits only gate advanced features or paid-provider basic features.
    //
    //  ── Shikshara plan tiers ──────────────────────────────────────────────────
    //  free  → 0          (no AI — 14-day trial)
    //  lite  → 200 gen    (add-on access only — no bundled AI)
    //  pro   → 50 000 gen (AI generators + insights + smart triggers bundled)
    //  max   → unlimited  (full copilot suite)
    //
    //  ── Legacy slugs kept for backward compatibility ──────────────────────────

    /**
     * Weekly AI token budgets by plan slug.
     *
     * tokens = combined WEEKLY token allowance across ALL AI features:
     *   Copilot Q&A · Notice/SMS generators · Morning Briefing · Smart Trigger drafts
     *
     * Resets every Monday at midnight (school week rhythm).
     *
     * Tier design (Groq Llama 3.3-70B — completely free to us):
     *   free/null  →   30,000 tokens/week  ≈ 25 Copilot Q&A
     *   lite       →   50,000 tokens/week  ≈ 40 Copilot Q&A
     *   gold       →  100,000 tokens/week  ≈ 80 Copilot Q&A
     *   premium    →  200,000 tokens/week  ≈ 160 Copilot Q&A
     *   pro/max    →  unlimited
     */
    const PLAN_LIMITS = [
        // Shikshara tiers
        'free'    => ['generations' => 0,           'tokens' => 30_000],
        'lite'    => ['generations' => 200,         'tokens' => 50_000],
        'pro'     => ['generations' => 50_000,      'tokens' => PHP_INT_MAX],
        'max'     => ['generations' => PHP_INT_MAX, 'tokens' => PHP_INT_MAX],
        // Legacy slugs (kept so tenants on old plans don't suddenly lose access)
        'silver'  => ['generations' => 200,         'tokens' => 50_000],
        'gold'    => ['generations' => 1_000,       'tokens' => 100_000],
        'premium' => ['generations' => 5_000,       'tokens' => 200_000],
    ];

    /**
     * Weekly limits for add-on access (same rhythm as PLAN_LIMITS).
     */
    const ADDON_LIMITS = [
        'ai_unlimited' => ['generations' => PHP_INT_MAX, 'tokens' => PHP_INT_MAX],
        'ai_pro'       => ['generations' => 1000,        'tokens' => 100_000],
        'ai_starter'   => ['generations' => 200,         'tokens' => 50_000],
        'override'     => ['generations' => 200,         'tokens' => 50_000],
    ];

    // ── Feature tier — controls which provider is used ────────────────────────
    //
    //  'basic'    → always Groq (free, fast, zero cost to you)
    //               Homework, notices, SMS, report remarks, website copy
    //               These are simple drafts that any 70B model handles well.
    //
    //  'advanced' → Claude or OpenAI (paid, smarter reasoning)
    //               Insights, analytics, copilot — needs a reasoning model.
    //               School must have ai_pro or ai_unlimited add-on to access.

    const FEATURE_TIER = [
        self::NOTICE_GENERATOR   => 'basic',
        self::SMS_GENERATOR      => 'basic',
        self::HOMEWORK_GENERATOR => 'basic',
        self::REPORT_REMARKS     => 'basic',
        self::WEBSITE_CONTENT    => 'basic',
        self::LEAVE_APPLICATION  => 'basic',

        self::ATTENDANCE_INSIGHT => 'advanced',
        self::FEE_INSIGHT        => 'advanced',
        self::EXAM_INSIGHT       => 'advanced',

        self::COPILOT            => 'advanced',
        self::RISK_ANALYSIS      => 'advanced',
        self::KNOWLEDGE_BASE     => 'advanced',
        self::SCHOOL_HEALTH      => 'advanced',
    ];

    /** True when this feature should always route to Groq (free). */
    public static function isBasic(string $featureKey): bool
    {
        return (self::FEATURE_TIER[$featureKey] ?? 'basic') === 'basic';
    }

    /**
     * Best model to use per provider — school admins never need to pick this.
     * AIService reads this instead of storing a model SiteSetting.
     *
     * Gemini:  gemini-2.0-flash  — fast, free-tier generous (1 500 req/day)
     * Groq:    llama-3.3-70b     — free, fast, great for generators
     * OpenAI:  gpt-4o-mini       — cheap paid, strong reasoning
     * Claude:  claude-3-5-haiku  — best quality, most expensive
     */
    const DEFAULT_MODELS = [
        'groq'   => 'llama-3.3-70b-versatile',
        'gemini' => 'gemini-2.5-flash',
        'openai' => 'gpt-4o-mini',
        'claude' => 'claude-3-5-haiku-20241022',
    ];

    /**
     * Which AI providers each add-on tier unlocks.
     *
     *  AI Starter  → Groq + Gemini        (Gemini free-tier; no Claude/OpenAI cost)
     *  AI Pro      → + OpenAI + Claude    (paid providers unlocked)
     *  AI Unlimited→ all providers        (maximum flexibility)
     *  override    → Groq + Gemini        (SA module-access toggle, no add-on)
     */
    const ADDON_PROVIDERS = [
        'ai_unlimited' => ['groq', 'gemini', 'openai', 'claude'],
        'ai_pro'       => ['groq', 'gemini', 'openai', 'claude'],
        'ai_starter'   => ['groq', 'gemini'],
        'override'     => ['groq', 'gemini'],
    ];

    // ── Quality tier labels (what schools see instead of provider names) ──────

    const QUALITY_TIERS = [
        'standard' => [
            'label'       => 'Standard',
            'description' => 'Fast & reliable for everyday tasks',
            'icon'        => '🟢',
            'credit_cost' => 1,   // display hint — actual cost comes from AiModelPolicy
        ],
        'enhanced' => [
            'label'       => 'Enhanced',
            'description' => 'Smarter reasoning & richer answers',
            'icon'        => '🟡',
            'credit_cost' => 3,
        ],
        'premium' => [
            'label'       => 'Deep Think',
            'description' => 'Best quality — complex analysis',
            'icon'        => '🔴',
            'credit_cost' => 8,
        ],
    ];

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Human-readable label for a feature slug (strips ai_ prefix). */
    public static function label(string $slug): string
    {
        return ucwords(str_replace('_', ' ', ltrim($slug, 'ai_')));
    }

    /** True if the slug is a valid AI feature. */
    public static function isValid(string $slug): bool
    {
        return in_array($slug, self::ALL, strict: true);
    }

    /**
     * Return the list of AI providers this tenant is allowed to use,
     * based on their highest active AI add-on tier.
     *
     * Checked in most-generous-first order so a school with multiple
     * add-ons always gets the best set.
     *
     * Falls back to ['groq'] for SA module-access overrides (no add-on).
     *
     * @return string[]  e.g. ['groq'] or ['groq','claude']
     */
    public static function allowedProviders(string $tenantId): array
    {
        $activeAddons = \App\Models\TenantAddon::forTenant($tenantId)
            ->active()
            ->pluck('addon_slug')
            ->toArray();

        foreach (['ai_unlimited', 'ai_pro', 'ai_starter'] as $slug) {
            if (in_array($slug, $activeAddons, strict: true)) {
                return self::ADDON_PROVIDERS[$slug];
            }
        }

        // No purchased add-on — check for SA override (any AI feature granted)
        $hasOverride = \App\Models\TenantFeature::where('tenant_id', $tenantId)
            ->whereIn('feature', self::ALL)
            ->active()
            ->exists();

        // Groq + Gemini are always free — no add-on or plan upgrade needed.
        // Gemini 2.5 Flash free-tier gives 1,500 req/day — more than enough for
        // school content generators. OpenAI + Claude require a paid add-on.
        return $hasOverride
            ? self::ADDON_PROVIDERS['override']
            : ['groq', 'gemini'];
    }
}
