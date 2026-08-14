<?php

namespace App\Models\Assessment;

use App\Enums\EntryStatus;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request to change a mark after entry has closed.
 *
 * Three states and no more: pending, approved, rejected. "Applied" is a
 * timestamp rather than a state, because approving and applying can fail
 * independently — a reviewer can agree with a correction that the entry guards
 * then refuse, and collapsing the two would lose which of them happened.
 */
class ResultCorrection extends Model
{
    use HasTenantScope;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'result_corrections';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'assessment_subject_id', 'assessment_component_id',
        'student_id', 'current_marks', 'current_status', 'requested_marks', 'requested_status',
        'reason', 'status', 'requested_by', 'reviewed_by', 'reviewed_at', 'review_note', 'applied_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected $casts = [
        'current_marks'    => 'decimal:2',
        'requested_marks'  => 'decimal:2',
        'current_status'   => EntryStatus::class,
        'requested_status' => EntryStatus::class,
        'reviewed_at'      => 'datetime',
        'applied_at'       => 'datetime',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function subject(): BelongsTo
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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ── State ────────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** How the request reads on a worklist: "62 → 68", "62 → ABSENT". */
    public function summary(): string
    {
        return $this->describe($this->current_marks, $this->current_status)
            .' → '
            .$this->describe($this->requested_marks, $this->requested_status);
    }

    private function describe(mixed $marks, ?EntryStatus $status): string
    {
        // A zero is a score and must read as one; an absence has no number at
        // all, and printing 0 for it is the mistake this whole module is built
        // to avoid.
        if ($status === null) {
            return '—';
        }

        if (! $status->expectsValue()) {
            return strtoupper($status->label());
        }

        return $marks === null ? '—' : rtrim(rtrim(number_format((float) $marks, 2), '0'), '.');
    }
}
