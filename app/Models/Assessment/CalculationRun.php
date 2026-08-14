<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One execution of the calculation engine.
 *
 * Written before the work starts, so a run that crashes leaves evidence
 * instead of vanishing — a row stuck at "running" is itself the report that
 * something died.
 */
class CalculationRun extends Model
{
    use HasTenantScope;

    public const STATUS_RUNNING   = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED    = 'failed';

    /** A run older than this cannot still be alive; the process is gone. */
    public const STALE_AFTER_MINUTES = 30;

    protected $table = 'calculation_runs';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'status', 'trigger',
        'students', 'subjects', 'ranked', 'duration_ms',
        'error', 'triggered_by', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'students'    => 'integer',
        'subjects'    => 'integer',
        'ranked'      => 'integer',
        'duration_ms' => 'integer',
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * Runs that are genuinely still going.
     *
     * A crashed process leaves its row at "running" forever, and treating that
     * as live would lock an assessment out of ever being calculated again — the
     * guard would become the outage.
     */
    public function scopeLive($query)
    {
        return $query->where('status', self::STATUS_RUNNING)
            ->where('started_at', '>', now()->subMinutes(self::STALE_AFTER_MINUTES));
    }

    /** "1.4s", "340ms" — how a school reads a duration. */
    public function humanDuration(): ?string
    {
        if ($this->duration_ms === null) {
            return null;
        }

        return $this->duration_ms < 1000
            ? $this->duration_ms.'ms'
            : round($this->duration_ms / 1000, 1).'s';
    }
}
