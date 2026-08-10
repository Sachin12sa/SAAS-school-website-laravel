<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * How the remark line on a report is produced.
 *
 * A remark is NOT the same as pass/fail status (V2 §16) — it is commentary, and
 * a school may want none, an automatic one, a teacher-written one, or an
 * automatic default that a teacher may override.
 */
class RemarkRule extends Model
{
    use HasTenantScope;

    protected $table = 'remark_rules';

    public const MODE_NONE      = 'none';
    public const MODE_AUTOMATIC = 'automatic';
    public const MODE_MANUAL    = 'manual';
    public const MODE_BOTH      = 'both';

    public const MODES = [
        self::MODE_NONE      => 'No remark',
        self::MODE_AUTOMATIC => 'Automatic only',
        self::MODE_MANUAL    => 'Teacher writes it',
        self::MODE_BOTH      => 'Automatic default, teacher may override',
    ];

    /** What an automatic remark is derived from. */
    public const SOURCES = [
        'grade_band'        => 'The grade band remark',
        'percentage'        => 'Percentage thresholds',
        'achievement_level' => 'Achievement level (evaluation)',
        'attendance'        => 'Attendance summary',
        'trend'             => 'Performance trend',
    ];

    protected $fillable = [
        'tenant_id', 'name', 'mode', 'source', 'is_default', 'created_by',
    ];

    protected $attributes = [
        'mode'       => self::MODE_NONE,
        'source'     => 'grade_band',
        'is_default' => false,
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function producesAutomatic(): bool
    {
        return in_array($this->mode, [self::MODE_AUTOMATIC, self::MODE_BOTH], true);
    }

    public function allowsManual(): bool
    {
        return in_array($this->mode, [self::MODE_MANUAL, self::MODE_BOTH], true);
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->mode] ?? ucfirst((string) $this->mode);
    }
}
