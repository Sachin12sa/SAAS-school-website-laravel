<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpersonationLog extends Model
{
    public $timestamps = false; // we manage started_at / ended_at manually

    protected $fillable = [
        'super_admin_id',
        'super_admin_name',
        'tenant_id',
        'tenant_name',
        'impersonated_user_id',
        'impersonated_user_name',
        'reason',
        'ip_address',
        'user_agent',
        'started_at',
        'ended_at',
        'duration_seconds',
        // One-time-use nonce — prevents token replay attacks
        'entry_nonce',
        'nonce_used',
    ];

    protected $casts = [
        'started_at'  => 'datetime',
        'ended_at'    => 'datetime',
        'nonce_used'  => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'super_admin_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    /** Sessions still open (super admin hasn't exited yet) */
    public function scopeActive($query)
    {
        return $query->whereNull('ended_at');
    }

    /** Sessions for a specific tenant */
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Human-readable session duration, e.g. "12 min 34 sec" */
    public function formattedDuration(): string
    {
        if (is_null($this->duration_seconds)) {
            return $this->ended_at ? '—' : 'active';
        }
        $m = intdiv($this->duration_seconds, 60);
        $s = $this->duration_seconds % 60;
        return $m > 0 ? "{$m}m {$s}s" : "{$s}s";
    }
}
