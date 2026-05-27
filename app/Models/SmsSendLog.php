<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SmsSendLog extends Model
{
    use HasTenantScope;

    protected $table = 'sms_send_logs';

    protected $fillable = [
        'tenant_id',
        'sent_by',
        'message',
        'target_type',
        'target_label',
        'recipient_count',
        'driver',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    /**
     * Returns a human-readable target label, falling back to target_type.
     */
    public function getTargetLabelAttribute(mixed $value): string
    {
        if (! empty($value)) {
            return $value;
        }

        return match ($this->attributes['target_type'] ?? '') {
            'all'       => 'Everyone',
            'user_type' => 'By Role',
            'class'     => 'By Class',
            'selected'  => 'Specific Users',
            default     => ucfirst($this->attributes['target_type'] ?? ''),
        };
    }
}
