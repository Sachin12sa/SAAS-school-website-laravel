<?php

namespace App\Services\AI;

use App\Models\AiUsageLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * AI Credit Service — tracks and enforces daily AI credit budgets.
 *
 * Credits are a virtual currency that abstracts away raw provider costs.
 * Each quality tier has a different credit cost per call:
 *   Standard  (Groq)    → 1 credit
 *   Enhanced  (Gemini)  → 3 credits
 *   Premium   (Claude/GPT) → 8-10 credits
 *
 * Schools see "AI Credits" not provider names.
 * Super Admin controls credit weights and plan daily budgets.
 *
 * Usage is tracked in:
 *   - Redis (fast, 5-min TTL)  — real-time checks during requests
 *   - ai_usage_logs.credits_used — permanent audit trail
 *
 * Cache key format: ai_credits:{tenantId}:{Y-m-d}
 */
class AiCreditService
{
    // ── Daily credit budgets per plan ─────────────────────────────────────────
    //
    //  These are the number of virtual credits a school gets per day.
    //  At credit_weight=1 (Standard tier), this = max Groq calls/day.
    //  At credit_weight=3 (Enhanced), budget/3 = max Enhanced calls/day.
    //
    //  ── Shikshara plan tiers ──────────────────────────────────────────────────
    //  free    → 0      (no AI — trial only)
    //  lite    → 50     (~50 standard or ~16 enhanced)
    //  pro     → 1500   (bundled AI — generators + insights + triggers)
    //  max     → ∞      (full AI copilot suite — no cap)
    //
    //  ── Legacy slugs kept for backward compatibility ──────────────────────────
    //  silver / gold / premium map to lite/pro equivalents

    public const DAILY_BUDGETS = [
        // Shikshara tiers
        'free'    => 0,
        'lite'    => 50,
        'pro'     => 1500,
        'max'     => PHP_INT_MAX,
        // Legacy slugs (backward compat — tenants migrated via PlanSeeder)
        'silver'  => 50,
        'gold'    => 150,
        'premium' => 400,
    ];

    // ── Weekly credit budgets per plan ────────────────────────────────────────
    //
    //  Weekly limit prevents weekend abuse on monthly-reset plans.
    //  Typically 5× the daily limit.

    public const WEEKLY_BUDGETS = [
        // Shikshara tiers
        'free'    => 0,
        'lite'    => 250,
        'pro'     => 7500,
        'max'     => PHP_INT_MAX,
        // Legacy slugs
        'silver'  => 250,
        'gold'    => 750,
        'premium' => 2000,
    ];

    private const DAILY_CACHE_TTL  = 300;   // 5 min — Redis TTL for daily counter
    private const WEEKLY_CACHE_TTL = 300;   // 5 min — Redis TTL for weekly counter

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Get the daily credit budget for a plan slug.
     * Returns PHP_INT_MAX if unlimited (max plan).
     */
    public static function dailyBudget(string $planSlug): int
    {
        return self::DAILY_BUDGETS[$planSlug] ?? 0;
    }

    /**
     * Get the weekly credit budget for a plan slug.
     */
    public static function weeklyBudget(string $planSlug): int
    {
        return self::WEEKLY_BUDGETS[$planSlug] ?? 0;
    }

    /**
     * How many credits this tenant has consumed today.
     * Uses Redis cache (5-min TTL) backed by ai_usage_logs.
     */
    public static function dailyUsed(string $tenantId): int
    {
        $key = "ai_credits:{$tenantId}:" . now()->toDateString();

        return (int) Cache::remember($key, self::DAILY_CACHE_TTL, function () use ($tenantId) {
            return AiUsageLog::withoutGlobalScope(\App\Traits\HasTenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('status', 'success')
                ->whereDate('created_at', now()->toDateString())
                ->sum('credits_used');
        });
    }

    /**
     * How many credits this tenant has consumed this week (Mon–Sun).
     */
    public static function weeklyUsed(string $tenantId): int
    {
        $weekStart = now()->startOfWeek()->toDateString();
        $key       = "ai_credits_week:{$tenantId}:{$weekStart}";

        return (int) Cache::remember($key, self::WEEKLY_CACHE_TTL, function () use ($tenantId, $weekStart) {
            return AiUsageLog::withoutGlobalScope(\App\Traits\HasTenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('status', 'success')
                ->where('created_at', '>=', $weekStart)
                ->sum('credits_used');
        });
    }

    /**
     * Check whether this tenant can afford the given credit cost today.
     *
     * @param  string $tenantId
     * @param  string $planSlug
     * @param  int    $cost       Credits this call will consume
     * @return array{ok: bool, message: string, used: int, budget: int}
     */
    public static function canAfford(string $tenantId, string $planSlug, int $cost): array
    {
        $budget = self::dailyBudget($planSlug);

        // Unlimited plan — always ok
        if ($budget === PHP_INT_MAX) {
            return ['ok' => true, 'message' => '', 'used' => 0, 'budget' => PHP_INT_MAX];
        }

        // No AI on this plan
        if ($budget === 0) {
            return [
                'ok'      => false,
                'message' => 'AI is not available on your current plan.',
                'used'    => 0,
                'budget'  => 0,
            ];
        }

        $used = self::dailyUsed($tenantId);

        if (($used + $cost) > $budget) {
            $remaining = max(0, $budget - $used);
            return [
                'ok'      => false,
                'message' => "Daily AI credit limit reached. You have {$remaining} credits left today (resets at midnight). Upgrade your plan for more.",
                'used'    => $used,
                'budget'  => $budget,
            ];
        }

        // Weekly check
        $weekBudget = self::weeklyBudget($planSlug);
        if ($weekBudget !== PHP_INT_MAX) {
            $weekUsed = self::weeklyUsed($tenantId);
            if (($weekUsed + $cost) > $weekBudget) {
                $remaining = max(0, $weekBudget - $weekUsed);
                return [
                    'ok'      => false,
                    'message' => "Weekly AI credit limit reached. {$remaining} credits remaining this week (resets Monday). Upgrade your plan for more.",
                    'used'    => $used,
                    'budget'  => $budget,
                ];
            }
        }

        return ['ok' => true, 'message' => '', 'used' => $used, 'budget' => $budget];
    }

    /**
     * Increment the Redis daily + weekly counters after a successful call.
     * Called by AIService after a successful provider response.
     *
     * The ai_usage_logs.credits_used column is the source of truth;
     * Redis is just the fast read layer.
     */
    public static function increment(string $tenantId, int $credits): void
    {
        $dayKey   = "ai_credits:{$tenantId}:" . now()->toDateString();
        $weekKey  = "ai_credits_week:{$tenantId}:" . now()->startOfWeek()->toDateString();

        // Warm up cache if not set, then add
        $day  = (int) Cache::get($dayKey, 0);
        $week = (int) Cache::get($weekKey, 0);

        Cache::put($dayKey,  $day  + $credits, self::DAILY_CACHE_TTL);
        Cache::put($weekKey, $week + $credits, self::WEEKLY_CACHE_TTL);
    }

    /**
     * Full usage snapshot for the copilot UI panel.
     *
     * Returns daily + weekly used/budget + human-readable reset times.
     * Called by AiCopilotController::usage() via AJAX.
     *
     * @return array{
     *   daily_used: int, daily_budget: int, daily_pct: int, daily_reset: string,
     *   weekly_used: int, weekly_budget: int, weekly_pct: int, weekly_reset: string,
     *   unlimited: bool
     * }
     */
    public static function usageSnapshot(string $tenantId, string $planSlug): array
    {
        $daily  = self::dailyBudget($planSlug);
        $weekly = self::weeklyBudget($planSlug);

        if ($daily === PHP_INT_MAX) {
            return [
                'unlimited'    => true,
                'daily_used'   => 0,
                'daily_budget' => PHP_INT_MAX,
                'daily_pct'    => 0,
                'daily_reset'  => 'Never',
                'weekly_used'  => 0,
                'weekly_budget'=> PHP_INT_MAX,
                'weekly_pct'   => 0,
                'weekly_reset' => 'Never',
            ];
        }

        $dailyUsed  = self::dailyUsed($tenantId);
        $weeklyUsed = self::weeklyUsed($tenantId);

        return [
            'unlimited'    => false,
            'daily_used'   => $dailyUsed,
            'daily_budget' => $daily,
            'daily_pct'    => $daily > 0 ? min(100, (int) round($dailyUsed / $daily * 100)) : 0,
            'daily_reset'  => now()->addDay()->startOfDay()->format('g:i A') . ' (midnight)',
            'weekly_used'  => $weeklyUsed,
            'weekly_budget'=> $weekly,
            'weekly_pct'   => $weekly > 0 ? min(100, (int) round($weeklyUsed / $weekly * 100)) : 0,
            'weekly_reset' => now()->next('Monday')->format('D, d M'),
        ];
    }
}
