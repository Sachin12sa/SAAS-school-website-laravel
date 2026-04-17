<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImpersonationRequest extends Model
{
    protected $fillable = [
        'tenant_id', 'tenant_name',
        'requested_by_user_id', 'requested_by_name',
        'issue_title', 'issue_description',
        'status',
        'handled_by_admin_id', 'handled_by_admin_name', 'handled_at',
        'rejection_note',
        'impersonation_log_id',
        'expires_at',
    ];

    protected $casts = [
        'expires_at'  => 'datetime',
        'handled_at'  => 'datetime',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'pending')
                     ->where('expires_at', '>', now());
    }

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isPast();
    }

    /** Human-readable time remaining, e.g. "18 hours left" */
    public function expiresIn(): string
    {
        if (! $this->isPending()) return '—';
        return $this->expires_at->diffForHumans(['parts' => 1, 'short' => true]);
    }

    public function statusBadgeStyle(): array
    {
        return match ($this->status) {
            'pending'   => ['bg' => 'rgba(245,166,35,.12)', 'color' => '#f5a623', 'label' => 'Pending'],
            'approved'  => ['bg' => 'rgba(0,212,160,.12)',  'color' => '#00d4a0', 'label' => 'Approved'],
            'completed' => ['bg' => 'rgba(107,107,128,.12)','color' => '#9b9baa', 'label' => 'Completed'],
            'rejected'  => ['bg' => 'rgba(255,77,77,.12)',  'color' => '#ff6b6b', 'label' => 'Rejected'],
            'expired'   => ['bg' => 'rgba(107,107,128,.12)','color' => '#6b6b80', 'label' => 'Expired'],
            default     => ['bg' => 'rgba(107,107,128,.12)','color' => '#6b6b80', 'label' => $this->status],
        };
    }
}
