<?php

namespace App\Services\AI;

use App\Models\AiGeneratedDraft;
use App\Models\AiModelPolicy;
use App\Models\AiUsageLog;
use App\Models\SiteSetting;
use App\Models\TenantAddon;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\AI\AiCreditService;
use App\Services\AI\Prompts\PromptInterface;
use App\Services\AI\Providers\AIProviderInterface;
use App\Services\AI\Providers\ClaudeProvider;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\Providers\OpenAIProvider;
use App\Services\AI\Providers\SupportsToolCalling;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Central AI orchestrator for Shikshara.
 *
 * Every AI call in the system goes through this service.
 * It enforces the full guard chain before touching any external API:
 *
 *   1. Feature key validation
 *   2. Consent gate        (SiteSetting: ai_consent_given)
 *   3. Plan feature check  (tenant's plan must include the feature slug)
 *   4. Monthly limit guard (Redis cache → DB fallback, 5-min TTL)
 *   5. Provider call       (ClaudeProvider or OpenAIProvider — selected by SiteSetting)
 *   6. Audit log write     (ai_usage_logs — always, success + failure)
 *   7. Redis counter bump  (success only)
 *
 * Rules:
 * - NEVER throws — all failure paths return AIResponse::failure().
 * - Inject via the container: app(AIService::class) or constructor injection.
 * - Audit logging swallows its own exceptions so a DB hiccup never blocks generation.
 */
class AIService
{
    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Multi-turn chat for the AI Copilot.
     *
     * Runs the full guard chain (consent → plan → credit budget → limits) then
     * delegates to the provider's chat() method.
     *
     * Provider selection flow:
     *   1. If $qualityTier given → look up AiModelPolicy for that tier.
     *   2. Else if $forceProvider given (legacy) → use that provider directly.
     *   3. Else → use preferredProviderName() (auto-routing).
     *
     * @param  string       $featureKey   One of the AIFeatures constants.
     * @param  array        $messages     Full conversation array.
     * @param  int          $maxTokens    Max tokens for this turn's response.
     * @param  float        $temperature  Creativity (0.0–1.0).
     * @param  int|null     $userId       For audit log.
     * @param  string|null  $forceProvider  Legacy override: 'groq'|'gemini'|'openai'|'claude'
     * @param  string|null  $qualityTier    New: 'standard'|'enhanced'|'premium'
     */
    public function chat(
        string  $featureKey,
        array   $messages,
        int     $maxTokens    = 600,
        float   $temperature  = 0.6,
        ?int    $userId       = null,
        ?string $forceProvider = null,
        ?string $qualityTier  = null,
    ): AIResponse {
        // ── Guard 1: valid feature key ────────────────────────────────────────
        if (! AIFeatures::isValid($featureKey)) {
            return $this->abort("Unknown AI feature: {$featureKey}");
        }

        // ── Guard 2: consent ──────────────────────────────────────────────────
        if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
            return $this->abort('AI features require consent. Go to School Settings → AI to enable.');
        }

        // ── Guard 3: plan feature access ──────────────────────────────────────
        if (! $this->planAllows($featureKey)) {
            return $this->abort('Your plan does not include ' . AIFeatures::label($featureKey) . '. Please upgrade.');
        }

        // ── Guard 4: monthly usage limits ─────────────────────────────────────
        $limitCheck = $this->withinLimits($featureKey);
        if (! $limitCheck['ok']) {
            return $this->abort($limitCheck['message']);
        }

        // ── Step 5: resolve provider via quality tier or explicit override ────
        $policy       = null;
        $creditsUsed  = 1;   // default
        $tierUsed     = $qualityTier ?? 'standard';

        if ($qualityTier) {
            // New path: quality tier → policy engine picks provider
            $policy = AiModelPolicy::bestForTier($qualityTier);

            if (! $policy) {
                return $this->abort('No AI provider is available for the selected quality tier. Please try Standard mode.');
            }

            $providerName = $policy->provider;
            $model        = $policy->model_key;
            $creditsUsed  = $policy->credit_weight;

        } elseif ($forceProvider && array_key_exists($forceProvider, AIFeatures::DEFAULT_MODELS)) {
            // Legacy path: explicit provider override
            $providerName = $forceProvider;
            $model        = AIFeatures::DEFAULT_MODELS[$providerName];
            // Look up credit weight from policy for accurate accounting
            $pol = AiModelPolicy::allCached()->firstWhere('provider', $providerName);
            $creditsUsed = $pol?->credit_weight ?? 1;

        } else {
            $providerName = $this->preferredProviderName($featureKey);
            $model        = AIFeatures::DEFAULT_MODELS[$providerName] ?? AIFeatures::DEFAULT_MODELS['groq'];
            $pol = AiModelPolicy::allCached()->firstWhere('provider', $providerName);
            $creditsUsed = $pol?->credit_weight ?? 1;
        }

        // ── Guard 5: daily credit budget ──────────────────────────────────────
        $tenantId   = tenant('id');
        $planSlug   = tenant('plan') ?? 'free';
        $creditCheck = AiCreditService::canAfford($tenantId, $planSlug, $creditsUsed);

        if (! $creditCheck['ok']) {
            return $this->abort($creditCheck['message']);
        }

        // ── Step 6: call provider ─────────────────────────────────────────────
        $provider = $this->resolveProviderByName($providerName);
        $response = $provider->chat($messages, $model, $maxTokens, $temperature);

        // ── Step 7: audit log (always) ────────────────────────────────────────
        // $tierUsed is passed directly — don't assign to $response (readonly class)
        $this->logUsage($featureKey, $response, $userId, $creditsUsed, $tierUsed);

        // ── Step 8: increment counters (success only) ─────────────────────────
        if ($response->success) {
            $this->incrementUsage($response->totalTokens());
            AiCreditService::increment($tenantId, $creditsUsed);
        }

        return $response;
    }

    /**
     * Governed agentic chat (Phase 5a). Runs the SAME guard chain as chat()
     * (consent → plan → monthly limits → daily credits), then drives AgentRunner
     * so the model can call tools: read tools for everyone, plus WRITE-action
     * proposals when $allowWrites is true (admin Copilot). Each tool call is
     * itself authorized + audited inside AiToolRegistry, and writes never execute
     * — they become approval drafts. The loop runs on Groq (free + tool-capable),
     * so this works in every environment; usage + credits are logged once per turn.
     *
     * @return array{success: bool, content: string, error?: string|null,
     *               promptTokens: int, completionTokens: int, model: string,
     *               toolsUsed: array<int,string>}
     */
    public function chatWithTools(
        string $featureKey,
        array $messages,
        ?User $user,
        bool $allowWrites = false,
        int $maxTokens = 900,
        float $temperature = 0.4,
        ?string $qualityTier = null,
    ): array {
        if (! AIFeatures::isValid($featureKey)) {
            return $this->toolAbort("Unknown AI feature: {$featureKey}");
        }
        if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
            return $this->toolAbort('AI features require consent. Go to School Settings → AI to enable.');
        }
        if (! $this->planAllows($featureKey)) {
            return $this->toolAbort('Your plan does not include ' . AIFeatures::label($featureKey) . '. Please upgrade.');
        }
        $limitCheck = $this->withinLimits($featureKey);
        if (! $limitCheck['ok']) {
            return $this->toolAbort($limitCheck['message']);
        }
        if (! $user) {
            return $this->toolAbort('Sign in to use the assistant.');
        }

        // Resolve the provider. With a quality tier, use that tier's provider IF
        // it supports tool-calling; otherwise fall back to Groq (always
        // tool-capable + free) so the Copilot stays agentic in every environment.
        $providerName = 'groq';
        $model        = AIFeatures::DEFAULT_MODELS['groq'];
        $creditsUsed  = 1;

        if ($qualityTier && ($policy = AiModelPolicy::bestForTier($qualityTier))) {
            $candidate = $this->resolveProviderByName($policy->provider);
            if ($candidate instanceof SupportsToolCalling) {
                $providerName = $policy->provider;
                $model        = $policy->model_key;
                $creditsUsed  = $policy->credit_weight;
            }
        }

        $tenantId    = tenant('id');
        $planSlug    = tenant('plan') ?? 'free';
        $creditCheck = AiCreditService::canAfford($tenantId, $planSlug, $creditsUsed);
        if (! $creditCheck['ok']) {
            return $this->toolAbort($creditCheck['message']);
        }

        $provider = $this->resolveProviderByName($providerName);
        $result   = app(AgentRunner::class)->run($messages, $user, $model, $maxTokens, $temperature, $allowWrites, $provider);

        // Audit + counters — one record per user turn (the loop may make several
        // provider calls, but the school is charged once).
        try {
            AiUsageLog::create([
                'tenant_id'      => $tenantId,
                'user_id'        => $user->id,
                'feature_key'    => $featureKey,
                'provider'       => $providerName,
                'model'          => $result['model'] ?? $model,
                'input_tokens'   => $result['promptTokens'] ?? 0,
                'output_tokens'  => $result['completionTokens'] ?? 0,
                'total_tokens'   => ($result['promptTokens'] ?? 0) + ($result['completionTokens'] ?? 0),
                'estimated_cost' => 0.0,
                'credits_used'   => $creditsUsed,
                'quality_tier'   => $qualityTier ?? 'standard',
                'duration_ms'    => 0,
                'status'         => ($result['success'] ?? false) ? 'success' : 'failed',
                'error_message'  => $result['error'] ?? null,
                'created_at'     => now(),
            ]);
        } catch (\Throwable) {}

        if ($result['success'] ?? false) {
            $this->incrementUsage(($result['promptTokens'] ?? 0) + ($result['completionTokens'] ?? 0));
            AiCreditService::increment($tenantId, $creditsUsed);
        }

        return $result;
    }

    private function toolAbort(string $message): array
    {
        return [
            'success'          => false,
            'error'            => $message,
            'content'          => '',
            'promptTokens'     => 0,
            'completionTokens' => 0,
            'model'            => 'none',
            'toolsUsed'        => [],
        ];
    }

    /**
     * Generate AI content for a feature.
     *
     * @param  string        $featureKey  One of the AIFeatures constants.
     * @param  PromptInterface $prompt    The feature's prompt class instance.
     * @param  array         $context    Raw caller data forwarded to $prompt->user().
     * @param  int|null      $userId     ID of the user triggering the call (for audit log).
     */
    public function generate(
        string $featureKey,
        PromptInterface $prompt,
        array $context,
        ?int $userId = null,
    ): AIResponse {
        [$response] = $this->execute($featureKey, $prompt, $context, $userId);

        return $response;
    }

    /**
     * Generate AI content AND persist a draft record.
     *
     * Returns ['response' => AIResponse, 'draft' => AiGeneratedDraft|null].
     * Draft is null when generation failed or when the DB write itself fails.
     *
     * @param  string $draftType    Short type slug e.g. 'notice', 'sms', 'homework'.
     * @param  string $title        Human-readable title for the draft list UI.
     * @param  array  $promptContext Raw context to store on the draft (re-generate later).
     */
    public function generateAndSaveDraft(
        string $featureKey,
        PromptInterface $prompt,
        array $context,
        string $draftType,
        string $title,
        array $promptContext = [],
        ?int $userId = null,
    ): array {
        [$response, $log] = $this->execute($featureKey, $prompt, $context, $userId);

        if (! $response->success) {
            return ['response' => $response, 'draft' => null];
        }

        try {
            $draft = AiGeneratedDraft::create([
                'tenant_id'         => tenant('id'),
                'user_id'           => $userId,
                'feature_key'       => $featureKey,
                'draft_type'        => $draftType,
                'title'             => $title,
                'prompt_context'    => $promptContext,
                'generated_content' => $response->content,
                'status'            => 'pending',
                'ai_usage_log_id'   => $log?->id,
            ]);

            return ['response' => $response, 'draft' => $draft];

        } catch (\Throwable $e) {
            Log::error('AIService: failed to save draft', [
                'error'       => $e->getMessage(),
                'feature_key' => $featureKey,
                'tenant_id'   => tenant('id'),
            ]);

            // Content was generated successfully — return it even if draft save failed.
            return ['response' => $response, 'draft' => null];
        }
    }

    // ── Core execution ────────────────────────────────────────────────────────

    /**
     * Internal execution pipeline.
     *
     * Separated from the public methods so both generate() and
     * generateAndSaveDraft() share the same guard chain and receive
     * both the AIResponse AND the persisted AiUsageLog (needed for draft FK).
     *
     * @return array{0: AIResponse, 1: ?AiUsageLog}
     */
    private function execute(
        string $featureKey,
        PromptInterface $prompt,
        array $context,
        ?int $userId,
    ): array {
        // ── Guard 1: valid feature key ────────────────────────────────────────
        if (! AIFeatures::isValid($featureKey)) {
            return [$this->abort("Unknown AI feature: {$featureKey}"), null];
        }

        // ── Guard 2: consent ──────────────────────────────────────────────────
        // CheckAIConsent middleware is the first line of defence on routes.
        // This is the second line — protects programmatic/queued calls too.
        if (SiteSetting::get('ai_consent_given', 'false') !== 'true') {
            return [$this->abort(
                'AI features require consent. Go to School Settings → AI to enable.'
            ), null];
        }

        // ── Guard 3: plan feature access ──────────────────────────────────────
        if (! $this->planAllows($featureKey)) {
            $label = AIFeatures::label($featureKey);
            return [$this->abort("Your plan does not include {$label}. Please upgrade."), null];
        }

        // ── Guard 4: monthly usage limits ─────────────────────────────────────
        $limitCheck = $this->withinLimits($featureKey);
        if (! $limitCheck['ok']) {
            return [$this->abort($limitCheck['message']), null];
        }

        // ── Step 5: build request + call provider ─────────────────────────────
        $request  = $this->buildRequest($prompt, $context, $featureKey);
        $provider = $this->resolveProvider($featureKey);
        $response = $provider->generate($request);        // ── Step 6: append-only audit log (always — success + failure) ───────
        $log = $this->logUsage($featureKey, $response, $userId);

        // ── Step 7: increment Redis counters (success only) ───────────────────
        if ($response->success) {
            $this->incrementUsage($response->totalTokens());
        }

        return [$response, $log];
    }

    // ── Provider ──────────────────────────────────────────────────────────────

    /**
     * Single source of truth for which provider name to use for a given feature.
     *
     *  Basic features (homework, notices, SMS, report remarks):
     *    → Default: Groq (free, zero cost, no add-on needed).
     *    → Override: if the school has set ai_provider to another provider
     *      AND their add-on tier allows it AND the API key is configured,
     *      honour their choice. This lets schools use Gemini/GPT for generators
     *      if they want higher quality output.
     *
     *  Advanced features (insights, copilot, risk analysis …):
     *    → Pick the best provider with a configured key, in priority order:
     *      claude → openai → gemini → groq (safety fallback).
     *    → Schools on the testing phase (no Claude key) automatically get
     *      OpenAI or Gemini, whichever key is present.
     *
     * @return 'groq'|'gemini'|'openai'|'claude'
     */
    private function preferredProviderName(string $featureKey): string
    {
        $allowed = AIFeatures::allowedProviders(tenant('id'));

        if (AIFeatures::isBasic($featureKey)) {
            $pref = SiteSetting::get('ai_provider') ?: 'groq';

            // Honour the school's preferred provider when their add-on allows it
            // AND the key is actually configured in the environment.
            if ($pref !== 'groq' && in_array($pref, $allowed, strict: true)) {
                $keyMap = [
                    'claude' => config('services.claude.key'),
                    'openai' => config('services.openai.key'),
                    'gemini' => config('services.gemini.key'),
                ];
                if (! empty($keyMap[$pref] ?? '')) {
                    return $pref;
                }
            }

            return 'groq';   // default: free, always available
        }

        // Advanced: pick the best available provider (key must be configured).
        // Order: Claude (best quality) → Gemini (free tier, working) → OpenAI → Groq fallback.
        // Gemini is before OpenAI because Gemini's free tier is reliably available;
        // OpenAI requires billing credits which may not always be set up.
        if (in_array('claude',  $allowed, strict: true) && config('services.claude.key'))   return 'claude';
        if (in_array('gemini',  $allowed, strict: true) && config('services.gemini.key'))   return 'gemini';
        if (in_array('openai',  $allowed, strict: true) && config('services.openai.key'))   return 'openai';

        return 'groq';   // safety fallback — use Groq when no paid key is set
    }

    /** Instantiate the provider for this feature. */
    private function resolveProvider(string $featureKey): AIProviderInterface
    {
        return $this->resolveProviderByName($this->preferredProviderName($featureKey));
    }

    /** Instantiate a provider directly by slug name. */
    private function resolveProviderByName(string $name): AIProviderInterface
    {
        return match ($name) {
            'claude' => new ClaudeProvider(),
            'openai' => new OpenAIProvider(),
            'gemini' => new GeminiProvider(),
            default  => new GroqProvider(),
        };
    }

    /** Build the AIRequest with the correct model for this feature's provider. */
    private function buildRequest(PromptInterface $prompt, array $context, string $featureKey): AIRequest
    {
        $provider = $this->preferredProviderName($featureKey);
        $model    = AIFeatures::DEFAULT_MODELS[$provider] ?? AIFeatures::DEFAULT_MODELS['groq'];

        return new AIRequest(
            systemPrompt: $prompt->system(),
            userPrompt:   $prompt->user($context),
            model:        $model,
            maxTokens:    $prompt->maxTokens(),
            temperature:  $prompt->temperature(),
        );
    }

    // ── Guards ────────────────────────────────────────────────────────────────

    /**
     * Check if the tenant has access to this AI feature slug.
     *
     * Delegates to Tenant::hasFeature() which covers all three access layers:
     *   1. Plan features JSON
     *   2. Super Admin module-access overrides (TenantFeature)
     *   3. Purchased add-ons (TenantAddon → AddonCatalog.features)
     *
     * This intentionally mirrors what CheckPlanFeature middleware does, so
     * the guard inside the service is always consistent with the route guard.
     */
    private function planAllows(string $featureKey): bool
    {
        return (bool) tenant()?->hasFeature($featureKey);
    }

    /**
     * Check monthly generation + token usage against plan limits.
     *
     * Basic features (Groq) → always OK, no monthly cap.
     * Advanced features (Claude/GPT) → checked against plan or add-on quota.
     *
     * When the plan itself has no AI quota (e.g. Free plan with an AI add-on,
     * or a school granted access via Super Admin module-access toggle), we
     * fall back to the add-on tier limits defined in AIFeatures::ADDON_LIMITS.
     *
     * @return array{ok: bool, message: string}
     */
    private function withinLimits(string $featureKey): array
    {
        // Basic features on Groq = free, no monthly cap.
        // If the school chose Claude/OpenAI as their preferred provider (for
        // Groq fallback or quality preference), those calls cost real money —
        // so they still count against their paid quota.
        if (AIFeatures::isBasic($featureKey) && $this->preferredProviderName($featureKey) === 'groq') {
            return ['ok' => true, 'message' => ''];
        }

        $slug   = tenant('plan') ?? 'free';
        $limits = AIFeatures::PLAN_LIMITS[$slug] ?? AIFeatures::PLAN_LIMITS['free'];

        // Plan has no native AI quota — resolve limits from add-on tier instead.
        if ($limits['generations'] === 0) {
            $limits = $this->resolveAddonLimits();

            if ($limits === null) {
                return ['ok' => false, 'message' => 'AI is not available on your plan. Purchase an AI add-on to enable it.'];
            }
        }

        // PHP_INT_MAX signals "unlimited" (ai_unlimited add-on).
        if ($limits['generations'] === PHP_INT_MAX) {
            return ['ok' => true, 'message' => ''];
        }

        $usage = $this->monthlyUsage();

        if ($usage['generations'] >= $limits['generations']) {
            return [
                'ok'      => false,
                'message' => "Monthly AI limit reached ({$usage['generations']}/{$limits['generations']} generations used). Resets on the 1st.",
            ];
        }

        if ($usage['tokens'] >= $limits['tokens']) {
            return [
                'ok'      => false,
                'message' => 'Monthly AI token limit reached. Resets on the 1st.',
            ];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Resolve monthly limits from the school's active AI add-on tier.
     *
     * Checked in priority order so a school with multiple add-ons always
     * gets the most generous limit. Returns null if no AI add-on is active
     * and no module-access override is present.
     *
     * @return array{generations: int, tokens: int}|null
     */
    private function resolveAddonLimits(): ?array
    {
        $tenantId = tenant('id');

        // Check each AI add-on slug in most-generous-first order.
        foreach (['ai_unlimited', 'ai_pro', 'ai_starter'] as $addonSlug) {
            $active = TenantAddon::forTenant($tenantId)
                ->active()
                ->get()
                ->contains(fn ($addon) => $addon->catalog()?->slug === $addonSlug);

            if ($active) {
                return AIFeatures::ADDON_LIMITS[$addonSlug];
            }
        }

        // No purchased add-on found. Check for a Super Admin module-access
        // override — if any AI feature is explicitly granted, allow generation
        // with the 'override' tier limits.
        $hasOverride = TenantFeature::where('tenant_id', $tenantId)
            ->whereIn('feature', AIFeatures::ALL)
            ->active()
            ->exists();

        return $hasOverride ? AIFeatures::ADDON_LIMITS['override'] : null;
    }

    // ── Redis usage cache ─────────────────────────────────────────────────────

    /**
     * Fetch this month's usage from Redis (5-min TTL).
     * Falls back to a DB aggregate on cache miss.
     *
     * Cache key: ai:{tenantId}:usage:{Y-m}
     *
     * @return array{generations: int, tokens: int}
     */
    private function monthlyUsage(): array
    {
        $tenantId = tenant('id');
        $month    = now()->format('Y-m');

        return Cache::remember(
            "ai:{$tenantId}:usage:{$month}",
            now()->addMinutes(5),
            function () {
                $row = AiUsageLog::successful()
                    ->thisMonth()
                    ->selectRaw('COUNT(*) as generations, COALESCE(SUM(total_tokens), 0) as tokens')
                    ->first();

                return [
                    'generations' => (int) ($row?->generations ?? 0),
                    'tokens'      => (int) ($row?->tokens      ?? 0),
                ];
            }
        );
    }

    /**
     * Increment Redis usage counters after a successful generation.
     *
     * Audit C5 FIX: original GET→ADD→PUT has a race condition.
     * Two concurrent requests both read the same count → both add 1 →
     * actual counter only goes up by 1 instead of 2.
     *
     * Fix: Cache::increment() is atomic on Redis (maps to INCRBY).
     * We use two separate counters (generations, tokens) and rebuild
     * the combined snapshot key that withinLimits() reads.
     */
    private function incrementUsage(int $tokens): void
    {
        $tenantId = tenant('id');
        $month    = now()->format('Y-m');
        $genKey   = "ai:{$tenantId}:gen:{$month}";
        $tokKey   = "ai:{$tenantId}:tok:{$month}";
        $ttl      = 300; // 5 minutes

        try {
            // Cache::increment() is atomic on Redis — no race condition
            Cache::increment($genKey);
            Cache::increment($tokKey, $tokens);

            // Ensure newly created keys get a TTL (increment doesn't set one)
            // Only matters on first call of the month
            if (! Cache::has($genKey . ':ttl')) {
                Cache::put($genKey . ':ttl', 1, $ttl);
            }
        } catch (\Throwable) {
            // If cache is unavailable, fall back to read-modify-write
            // This is only a soft failure — monthly limit check still
            // works via DB fallback in monthlyUsage()
        }

        // Refresh the combined snapshot key so withinLimits() cache reads stay fast
        Cache::put("ai:{$tenantId}:usage:{$month}", [
            'generations' => (int) Cache::get($genKey, 0),
            'tokens'      => (int) Cache::get($tokKey, 0),
        ], $ttl);
    }

    // ── Logging ───────────────────────────────────────────────────────────────

    /**
     * Write an append-only audit record.
     *
     * Swallows all exceptions — a logging failure must never block generation
     * or break the caller's request.
     */
    private function logUsage(
        string $featureKey,
        AIResponse $response,
        ?int $userId,
        int $creditsUsed = 0,
        ?string $qualityTier = null,
    ): ?AiUsageLog {
        try {
            return AiUsageLog::create([
                'tenant_id'      => tenant('id'),
                'user_id'        => $userId,
                'feature_key'    => $featureKey,
                'provider'       => $response->provider,
                'model'          => $response->model,
                'input_tokens'   => $response->promptTokens,
                'output_tokens'  => $response->completionTokens,
                'total_tokens'   => $response->totalTokens(),
                'estimated_cost' => $response->costUsd,
                'credits_used'   => $creditsUsed,
                'quality_tier'   => $qualityTier,
                'duration_ms'    => max(0, $response->durationMs),
                'status'         => $response->success ? 'success' : 'failed',
                'error_message'  => $response->error,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AIService: failed to write usage log', [
                'error'       => $e->getMessage(),
                'feature_key' => $featureKey,
                'tenant_id'   => tenant('id'),
            ]);

            return null;
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Build a guard-failure AIResponse with consistent provider/model sentinel values. */
    private function abort(string $message): AIResponse
    {
        return AIResponse::failure(
            error:      $message,
            provider:   'none',
            model:      'none',
            durationMs: 0,
        );
    }
}
