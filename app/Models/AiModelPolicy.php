<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * AI Model Policy — Super Admin controlled provider configuration.
 *
 * Schools never see provider names. They select a quality tier.
 * This table maps quality tier → provider, with credit weights + caps.
 *
 * Cached for 5 minutes to avoid a DB hit on every AI request.
 * Super Admin saves → cache busted automatically via model events.
 */
class AiModelPolicy extends Model
{
    protected $table = 'ai_model_policies';

    protected $fillable = [
        'provider',
        'display_name',
        'model_key',
        'quality_tier',
        'credit_weight',
        'daily_global_limit',
        'enabled',
        'priority',
    ];

    protected $casts = [
        'credit_weight'      => 'integer',
        'daily_global_limit' => 'integer',
        'enabled'            => 'boolean',
        'priority'           => 'integer',
    ];

    // ── Cache management ─────────────────────────────────────────────────────

    private const CACHE_KEY = 'ai_model_policies_all';
    private const CACHE_TTL = 300; // 5 minutes

    /** Bust the policy cache whenever a policy row is saved or deleted. */
    protected static function booted(): void
    {
        static::saved(fn ()   => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * All policies, cached.
     *
     * @return \Illuminate\Database\Eloquent\Collection<self>
     */
    public static function allCached()
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, fn () =>
            static::orderBy('quality_tier')->orderBy('priority')->get()
        );
    }

    /**
     * Best enabled provider for a given quality tier.
     *
     * Returns the lowest-priority (highest preference) enabled policy
     * for the requested tier. Falls back to the next-lower tier if
     * no policy is enabled for the requested tier.
     *
     * Fallback chain: premium → enhanced → standard
     *
     * @return self|null
     */
    public static function bestForTier(string $tier): ?self
    {
        $all = static::allCached();

        $tiers = match ($tier) {
            'premium'  => ['premium', 'enhanced', 'standard'],
            'enhanced' => ['enhanced', 'standard'],
            default    => ['standard'],
        };

        foreach ($tiers as $t) {
            $match = $all->where('quality_tier', $t)
                         ->where('enabled', true)
                         ->sortBy('priority')
                         ->first();

            if ($match) return $match;
        }

        return null;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Tier badge colour for UI. */
    public function tierBadgeClass(): string
    {
        return match ($this->quality_tier) {
            'enhanced' => 'warning',
            'premium'  => 'danger',
            default    => 'success',
        };
    }

    /** Tier icon for UI. */
    public function tierIcon(): string
    {
        return match ($this->quality_tier) {
            'enhanced' => '🟡',
            'premium'  => '🔴',
            default    => '🟢',
        };
    }
}
