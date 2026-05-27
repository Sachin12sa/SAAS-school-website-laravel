<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every AI output is stored here as a draft pending human approval.
 *
 * Core principle: AI suggests → admin approves → system acts.
 * Nothing acts on AI output directly — it always passes through this table first.
 *
 * Status flow:
 *   generating → pending → approved → published | sent
 *                       ↘ rejected
 *   pending → expired
 */
class AiGeneratedDraft extends Model
{
    use HasTenantScope;

    protected $table = 'ai_generated_drafts';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'feature_key',
        'draft_type',
        'title',
        'prompt_context',
        'generated_content',
        'status',
        'approved_by',
        'approved_at',
        'ai_usage_log_id',
    ];

    protected $casts = [
        'prompt_context' => 'array',
        'approved_at'    => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function usageLog(): BelongsTo
    {
        return $this->belongsTo(AiUsageLog::class, 'ai_usage_log_id');
    }

    // ── Status scopes ────────────────────────────────────────────────────────

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeForFeature(Builder $query, string $feature): Builder
    {
        return $query->where('feature_key', $feature);
    }

    public function scopeRecent(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // ── Status helpers ───────────────────────────────────────────────────────

    public function isGenerating(): bool { return $this->status === 'generating'; }
    public function isPending(): bool    { return $this->status === 'pending'; }
    public function isApproved(): bool   { return $this->status === 'approved'; }
    public function isRejected(): bool   { return $this->status === 'rejected'; }
    public function isPublished(): bool  { return $this->status === 'published'; }
    public function isSent(): bool       { return $this->status === 'sent'; }
    public function isExpired(): bool    { return $this->status === 'expired'; }

    public function isActedOn(): bool
    {
        return in_array($this->status, ['approved', 'published', 'sent', 'rejected', 'expired']);
    }

    // ── Status badge for UI ──────────────────────────────────────────────────

    /**
     * Returns [label, text-color, background-color] for badge rendering.
     */
    public function statusBadge(): array
    {
        return match ($this->status) {
            'generating' => ['Generating…', '#f59e0b', 'rgba(245,158,11,.12)'],
            'pending'    => ['Pending Review', '#818cf8', 'rgba(99,102,241,.12)'],
            'approved'   => ['Approved', '#00d4a0', 'rgba(0,212,160,.12)'],
            'rejected'   => ['Rejected', '#ff6b6b', 'rgba(255,77,77,.10)'],
            'published'  => ['Published', '#10b981', 'rgba(16,185,129,.12)'],
            'sent'       => ['Sent', '#10b981', 'rgba(16,185,129,.12)'],
            'expired'    => ['Expired', '#6b6b80', 'rgba(255,255,255,.05)'],
            default      => [ucfirst($this->status), '#6b6b80', 'rgba(255,255,255,.05)'],
        };
    }

    /** Feature key formatted for display — strips ai_ prefix. */
    public function featureLabel(): string
    {
        return ucwords(str_replace('_', ' ', ltrim($this->feature_key, 'ai_')));
    }
}
