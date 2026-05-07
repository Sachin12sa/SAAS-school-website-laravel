<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class LiveClassProviderSetting extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'provider',
        'is_enabled',
        'credentials',
        'options',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'credentials' => 'encrypted:array',
            'options' => 'array',
        ];
    }

    public static function provider(string $provider): ?self
    {
        return static::where('provider', $provider)->first();
    }
}
