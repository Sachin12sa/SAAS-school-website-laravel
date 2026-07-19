<?php

namespace App\Models\Cas;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's rating on one learning-outcome indicator for one session.
 *
 * Two-pass recording per the CDC guideline:
 *  - regular_rating/date  → नियमित पठनपाठनपछिको मूल्याङ्कन
 *  - support_rating/date  → थप सहायतापछिको मूल्याङ्कन (re-assessment after remedial help)
 *
 * The effective rating (used in all % formulas) is support_rating when present,
 * otherwise regular_rating — the re-assessment supersedes.
 */
class CasAssessment extends Model
{
    use HasTenantScope;

    protected $table = 'cas_assessments';

    /** Rating levels per Table 2 of the guideline. */
    public const LEVELS = [
        1 => ['en' => 'Below Basic', 'np' => 'आधारभूतभन्दा कम'],
        2 => ['en' => 'Basic',       'np' => 'आधारभूत'],
        3 => ['en' => 'Proficient',  'np' => 'दक्ष'],
        4 => ['en' => 'Advanced',    'np' => 'उच्च'],
    ];

    /** Assessment methods per Table 1 of the guideline. */
    public const METHODS = [
        'observation' => 'Observation (अवलोकन)',
        'oral'        => 'Oral work (मौखिक कार्य)',
        'written'     => 'Written work (लिखित कार्य)',
        'discussion'  => 'Conversation / Discussion (कुराकानी, छलफल)',
        'project'     => 'Project work (परियोजना कार्य)',
        'practical'   => 'Practical work (प्रयोगात्मक कार्य)',
        'performance' => 'Performance / Exhibition (कार्यसम्पादन तथा प्रदर्शन)',
        'peer'        => 'Peer assessment (सहपाठी मूल्याङ्कन)',
        'self'        => 'Self assessment (स्वमूल्याङ्कन)',
        'parent'      => 'Parent feedback (अभिभावक प्रतिक्रिया)',
    ];

    protected $fillable = [
        'tenant_id', 'academic_session_id', 'student_id', 'learning_outcome_id',
        'regular_rating', 'regular_date', 'support_rating', 'support_date',
        'method', 'remarks', 'rated_by',
    ];

    protected $casts = [
        'regular_rating' => 'integer',
        'support_rating' => 'integer',
        'regular_date'   => 'date',
        'support_date'   => 'date',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(LearningOutcome::class, 'learning_outcome_id');
    }

    public function ratedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by');
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    /** The rating that counts: re-assessment supersedes the regular one. */
    public function getEffectiveRatingAttribute(): ?int
    {
        return $this->support_rating ?? $this->regular_rating;
    }

    /** Needs remedial support: effective level 1-2 (guideline §annex 1.3). */
    public function getNeedsSupportAttribute(): bool
    {
        $r = $this->effective_rating;
        return $r !== null && $r <= 2;
    }

    public static function levelLabel(?int $rating, string $lang = 'en'): string
    {
        return $rating !== null ? (self::LEVELS[$rating][$lang] ?? (string) $rating) : '—';
    }
}
