<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A pending AI write-action awaiting human approval (Phase 3). Created by
 * AiToolRegistry::propose(); resolved by approveDraft()/rejectDraft(). Tenant
 * scoped so a school only ever sees its own queue.
 */
class AiActionDraft extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'requested_by', 'tool', 'arguments', 'summary',
        'status', 'decided_by', 'decided_at', 'result', 'error',
    ];

    protected $casts = [
        'arguments'  => 'array',
        'result'     => 'array',
        'decided_at' => 'datetime',
    ];

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
