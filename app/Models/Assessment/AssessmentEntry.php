<?php

namespace App\Models\Assessment;

use App\Enums\EntryStatus;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's mark for one scored thing (a component, or a subject that has
 * no components).
 *
 * Writes should go through EntryService, which enforces the maximum-marks
 * guard, the absent-is-not-zero invariant and the entry lock. The model keeps
 * the invariants that must hold no matter who writes.
 */
class AssessmentEntry extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_entries';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'assessment_subject_id', 'assessment_component_id',
        'student_id', 'obtained', 'status',
        'override_by', 'override_reason',
        'entered_by', 'entered_at',
        'is_locked', 'locked_by', 'locked_at',
    ];

    protected $attributes = [
        'status'    => 'not_entered',
        'is_locked' => false,
    ];

    protected $casts = [
        'status'     => EntryStatus::class,
        'obtained'   => 'decimal:2',
        'entered_at' => 'datetime',
        'locked_at'  => 'datetime',
        'is_locked'  => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function assessmentSubject(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubject::class, 'assessment_subject_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(AssessmentComponent::class, 'assessment_component_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForStudent(Builder $q, int $studentId): Builder
    {
        return $q->where('student_id', $studentId);
    }

    /** Rows a teacher still has to fill in. */
    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', EntryStatus::NotEntered->value);
    }

    // ── Invariants ───────────────────────────────────────────────────────────

    /**
     * The value this row contributes to a total. Absent, exempt and not-entered
     * rows contribute nothing — deliberately null rather than 0, so the
     * calculation layer can distinguish "scored zero" from "no score".
     */
    public function contributedValue(): ?float
    {
        return $this->status->contributesToTotal() ? (float) $this->obtained : null;
    }

    public function wasOverridden(): bool
    {
        return $this->override_by !== null;
    }

    protected static function booted(): void
    {
        // Absent is not zero, and a non-entered row never carries a number.
        // Enforced on the model so a bulk insert or a future importer cannot
        // reintroduce the V1 ambiguity.
        static::saving(function (self $entry) {
            $status = $entry->status instanceof EntryStatus
                ? $entry->status
                : EntryStatus::from((string) $entry->status);

            if (! $status->expectsValue()) {
                $entry->obtained = null;
            }
        });
    }
}
