<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'endpoint',
        'endpoint_hash',
        'public_key',
        'auth_token',
        'user_agent',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Store or update a subscription for the given user.
     * Safe to call on every page load — it upserts.
     */
    public static function upsertForUser(
        User $user,
        string $endpoint,
        ?string $publicKey,
        ?string $authToken,
        ?string $userAgent = null,
    ): self {
        $tenantId = function_exists('tenant') ? tenant('id') : $user->tenant_id;

        $endpointHash = hash('sha256', $endpoint);

        return static::updateOrCreate(
            [
                'tenant_id'     => $tenantId,
                'user_id'       => $user->id,
                'endpoint_hash' => $endpointHash,
            ],
            [
                'endpoint'     => $endpoint,
                'public_key'   => $publicKey,
                'auth_token'   => $authToken,
                'user_agent'   => $userAgent,
                'last_used_at' => now(),
            ]
        );
    }
}
