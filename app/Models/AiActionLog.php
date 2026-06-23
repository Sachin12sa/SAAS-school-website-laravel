<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit record for one AI tool invocation. Written by AiToolRegistry for every
 * allowed, denied, or errored call. Tenant-scoped so each school only ever sees
 * its own AI activity.
 */
class AiActionLog extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'user_id', 'tool', 'arguments', 'is_write', 'status', 'error',
    ];

    protected $casts = [
        'arguments' => 'array',
        'is_write'  => 'boolean',
    ];
}
