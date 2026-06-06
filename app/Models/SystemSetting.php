<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Central (non-tenant) key-value configuration store.
 *
 * Used for platform-wide settings that Super Admin controls:
 *   - AI credit budget overrides per plan
 *   - Future: platform feature flags, global rate limits
 *
 * Usage:
 *   SystemSetting::get('ai_credit_budgets', [])
 *   SystemSetting::set('ai_credit_budgets', ['gold' => 200, ...])
 */
class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Get a setting value, decoded from JSON if it's a JSON string.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();
        if (! $row) {
            return $default;
        }

        $decoded = json_decode($row->value, true);
        return $decoded !== null ? $decoded : $row->value;
    }

    /**
     * Upsert a setting value. Arrays / objects are JSON-encoded automatically.
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_string($value) ? $value : json_encode($value)],
        );
    }
}
