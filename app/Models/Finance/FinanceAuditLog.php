<?php

namespace App\Models\Finance;

use App\Helpers\NepaliCalendar;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * FinanceAuditLog — IMMUTABLE append-only ledger.
 *
 * - No updated_at column (TIMESTAMPS are disabled).
 * - delete() and update() throw RuntimeException.
 * - bs_display is pre-computed from NepaliCalendar on creation.
 */
class FinanceAuditLog extends Model
{
    use HasTenantScope;

    protected $table      = 'finance_audit_log';
    public    $timestamps = false; // Only created_at (set manually)

    protected $fillable = [
        'tenant_id', 'actor_id', 'actor_name', 'actor_role',
        'action', 'entity_type', 'entity_id', 'entity_ref_no',
        'description', 'old_values', 'new_values', 'amount',
        'student_id', 'student_name',
        'ad_timestamp', 'bs_display',
        'ip_address', 'user_agent', 'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values'   => 'array',
            'new_values'   => 'array',
            'metadata'     => 'array',
            'amount'       => 'decimal:2',
            'ad_timestamp' => 'datetime',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    // ── Immutability Guards ──────────────────────────────────────────────────

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \RuntimeException('Finance audit log entries are immutable and cannot be updated.');
    }

    public function delete(): bool|null
    {
        throw new \RuntimeException('Finance audit log entries are immutable and cannot be deleted.');
    }

    public static function truncate(): void
    {
        throw new \RuntimeException('Finance audit log cannot be truncated.');
    }

    // ── Boot: auto-compute BS display ───────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $entry->ad_timestamp ??= now();
            $entry->created_at    = $entry->ad_timestamp;

            // Pre-compute the BS date string for display
            if (empty($entry->bs_display)) {
                try {
                    $bs = NepaliCalendar::adToBs($entry->ad_timestamp);
                    if ($bs['year'] > 0) {
                        $entry->bs_display = $bs['year'] . ' ' . ($bs['month_name'] ?? '') . ' ' . $bs['day'];
                    }
                } catch (\Throwable) {
                    // BS conversion failed — leave null
                }
            }
        });
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }

    public function scopeForEntity(Builder $query, string $type, ?int $id = null): Builder
    {
        $q = $query->where('entity_type', $type);
        if ($id) {
            $q->where('entity_id', $id);
        }
        return $q;
    }

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeForActor(Builder $query, int $actorId): Builder
    {
        return $query->where('actor_id', $actorId);
    }

    public function scopeInRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('ad_timestamp', [$from . ' 00:00:00', $to . ' 23:59:59']);
    }
}
