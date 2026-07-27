<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        // Settings feed the landing pages → bust the home-page data cache,
        // and the whole-table settings map used by get()/map().
        $bust = function () {
            Cache::forget('platform_settings_map');
            \App\Http\Controllers\Central\LandingController::bustCache();
        };
        static::saved($bust);
        static::deleted($bust);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        // Read from the whole-table map (one query, memoised) instead of a
        // per-key query — pages that read many settings (e.g. the 10 admin
        // theme colours in the header) then cost 1 query, not 10.
        $value = static::map()[$key] ?? null;

        return $value ?? $default;
    }

    /** All settings as [key => value], cached once (one query). */
    public static function map(): array
    {
        return Cache::remember('platform_settings_map', 600, fn () => static::pluck('value', 'key')->all());
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        // The saved() hook busts the map cache; forget the legacy per-key key too.
        Cache::forget("platform_setting_{$key}");
        Cache::forget('platform_settings_map');
    }

    public static function setMany(array $data): void
    {
        foreach ($data as $key => $value) {
            static::set($key, $value);
        }
    }
}