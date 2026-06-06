<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FeeConfig extends Model
{
    use HasTenantScope;

    protected $table = 'fee_configs';

    protected $fillable = ['tenant_id', 'key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!tenancy()->initialized) {
            return $default;
        }

        $tenantId = tenant('id');
        $cacheKey = "fee_config:{$tenantId}:{$key}";

        return Cache::remember($cacheKey, 300, function () use ($key, $default) {
            $record = static::where('key', $key)->first();
            return $record ? $record->value : $default;
        });
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );

        if (tenancy()->initialized) {
            Cache::forget("fee_config:" . tenant('id') . ":{$key}");
        }
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = static::get($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes'], true);
    }
}
