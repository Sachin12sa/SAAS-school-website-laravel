<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable audit log for every AI API call.
 *
 * Never update a row — append only.
 * Used for: cost tracking, usage limits, Super Admin billing dashboard.
 */
class AiUsageLog extends Model
{
    use HasTenantScope;

    protected $table = 'ai_usage_logs';

    /**
     * No updated_at — this is an append-only audit log.
     * created_at is managed manually (dateTime column, not timestamp).
     */
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'feature_key',
        'provider',
        'model',
        'input_tokens',
        'output_tokens',
        'total_tokens',
        'estimated_cost',
        'credits_used',
        'quality_tier',
        'duration_ms',
        'status',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'input_tokens'   => 'integer',
        'output_tokens'  => 'integer',
        'total_tokens'   => 'integer',
        'estimated_cost' => 'float',
        'credits_used'   => 'integer',
        'duration_ms'    => 'integer',
        'created_at'     => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->startOfMonth());
    }

    public function scopeThisWeek(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->startOfWeek());
    }

    public function scopeForFeature(Builder $query, string $feature): Builder
    {
        return $query->where('feature_key', $feature);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    /** Human-readable cost string. */
    public function formattedCost(): string
    {
        return '$' . number_format($this->estimated_cost, 4);
    }

    /** Human-readable duration. */
    public function formattedDuration(): string
    {
        if ($this->duration_ms === null) return '—';
        if ($this->duration_ms < 1000)  return $this->duration_ms . 'ms';
        return round($this->duration_ms / 1000, 1) . 's';
    }

    /** Feature key formatted for display. */
    public function featureLabel(): string
    {
        return ucwords(str_replace('_', ' ', ltrim($this->feature_key, 'ai_')));
    }
}
