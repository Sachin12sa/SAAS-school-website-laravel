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

    /**
     * Get a single setting value.
     * NO caching — plain DB query, always safe.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Set a value. No cache to bust.
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['tenant_id' => tenant('id'), 'key' => $key],
            ['value'     => $value]
        );
    }
}