<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A frozen snapshot of published results plus the configuration that produced
 * them.
 *
 * Reports read a version, never the live tables — that is what lets a marksheet
 * issued last year be reprinted exactly, even after the school changes its
 * grading system.
 */
class ResultVersion extends Model
{
    use HasTenantScope;

    protected $table = 'result_versions';

    public const STATUS_CURRENT    = 'current';
    public const STATUS_SUPERSEDED = 'superseded';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'version', 'status',
        'payload', 'rule_snapshot', 'student_count',
        'reason', 'created_by', 'published_at', 'superseded_by',
    ];

    protected $attributes = [
        'version'       => 1,
        'status'        => self::STATUS_CURRENT,
        'student_count' => 0,
    ];

    protected $casts = [
        'payload'       => 'array',
        'rule_snapshot' => 'array',
        'version'       => 'integer',
        'student_count' => 'integer',
        'published_at'  => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCurrent(): bool
    {
        return $this->status === self::STATUS_CURRENT;
    }

    /** The frozen row for one student, as it was published. */
    public function resultFor(int $studentId): ?array
    {
        foreach ($this->payload ?? [] as $row) {
            if ((int) ($row['student_id'] ?? 0) === $studentId) {
                return $row;
            }
        }

        return null;
    }
}
