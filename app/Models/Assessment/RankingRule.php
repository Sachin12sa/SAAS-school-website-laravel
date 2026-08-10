<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Who is ranked, against whom, on what, and how ties break.
 *
 * Ranking is optional and independent — universities commonly do not rank at
 * all, and a school may want section ranks without class ranks.
 *
 * Defaults reproduce V1's proven convention exactly: dense ranks (1,1,3) on
 * percentage within the class, failed students included, absent students not.
 */
class RankingRule extends Model
{
    use HasTenantScope;

    protected $table = 'ranking_rules';

    public const POPULATIONS = [
        'section'     => 'Within the section',
        'class'       => 'Within the class/grade',
        'program'     => 'Within the programme',
        'institution' => 'Across the institution',
    ];

    public const METRICS = [
        'percentage' => 'Percentage',
        'total'      => 'Total marks',
        'gpa'        => 'GPA',
    ];

    /**
     * standard  1, 1, 3 — tied students share a rank and the next position is
     *           skipped. This is what V1's PositionService actually produces
     *           (its comment calls it "dense", which is the wrong term for it)
     *           and it is the usual school convention in Nepal, so it stays the
     *           default here.
     * dense     1, 1, 2 — tied students share a rank and no position is skipped.
     * ordinal   1, 2, 3 — ties broken deterministically, nobody shares a rank.
     */
    public const TIE_POLICY_STANDARD = 'standard';
    public const TIE_POLICY_DENSE    = 'dense';
    public const TIE_POLICY_ORDINAL  = 'ordinal';

    public const TIE_POLICIES = [
        self::TIE_POLICY_STANDARD => 'Standard (1, 1, 3)',
        self::TIE_POLICY_DENSE    => 'Dense (1, 1, 2)',
        self::TIE_POLICY_ORDINAL  => 'Ordinal (1, 2, 3)',
    ];

    protected $fillable = [
        'tenant_id', 'name', 'is_enabled', 'population', 'metric', 'tie_policy',
        'include_failed', 'include_absent', 'include_withheld', 'is_default', 'created_by',
    ];

    protected $attributes = [
        'is_enabled'       => true,
        'population'       => 'class',
        'metric'           => 'percentage',
        'tie_policy'       => self::TIE_POLICY_STANDARD,
        'include_failed'   => true,
        'include_absent'   => false,
        'include_withheld' => false,
        'is_default'       => false,
    ];

    protected $casts = [
        'is_enabled'       => 'boolean',
        'include_failed'   => 'boolean',
        'include_absent'   => 'boolean',
        'include_withheld' => 'boolean',
        'is_default'       => 'boolean',
    ];

    /** Whether a given student row takes part in ranking at all. */
    public function includes(bool $isAbsent, bool $isPass, bool $isWithheld = false): bool
    {
        if (! $this->is_enabled) {
            return false;
        }
        if ($isAbsent && ! $this->include_absent) {
            return false;
        }
        if ($isWithheld && ! $this->include_withheld) {
            return false;
        }
        if (! $isPass && ! $this->include_failed) {
            return false;
        }

        return true;
    }

    public function populationLabel(): string
    {
        return self::POPULATIONS[$this->population] ?? ucfirst((string) $this->population);
    }
}
