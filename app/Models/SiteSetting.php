<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'key', 'value'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    // ── Cache helpers ─────────────────────────────────────────────────────────

    private static function cacheKey(): string
    {
        return 'site_settings_' . (tenant('id') ?? 'central');
    }

    /**
     * Load ALL settings for the current tenant into a cached array (5-min TTL).
     * Called internally — single DB query per request cycle.
     */
    private static function allCached(): array
    {
        return \Illuminate\Support\Facades\Cache::remember(
            static::cacheKey(),
            300,  // 5 minutes
            fn () => static::pluck('value', 'key')->toArray()
        );
    }

    public static function bustCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget(static::cacheKey());
    }

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Get a single setting value (from cache — ~0 DB queries after first call).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default;
    }

    /**
     * Set a value and bust the cache so next request gets fresh data.
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['tenant_id' => tenant('id'), 'key' => $key],
            ['value'     => $value]
        );
        static::bustCache();
    }

    /**
     * Set many settings in ONE upsert and bust the cache once — far cheaper than
     * calling set() in a loop (which writes + busts the cache per key).
     *
     * @param  array<string,mixed>  $values  key => value
     */
    public static function setMany(array $values): void
    {
        if (empty($values)) {
            return;
        }

        $tenantId = tenant('id');
        $now = now();
        $rows = [];
        foreach ($values as $key => $value) {
            $rows[] = [
                'tenant_id'  => $tenantId,
                'key'        => (string) $key,
                'value'      => $value ?? '',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        static::upsert($rows, ['tenant_id', 'key'], ['value', 'updated_at']);
        static::bustCache();
    }
}