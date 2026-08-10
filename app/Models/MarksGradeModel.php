<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MarksGradeModel extends Model
{
    use HasTenantScope;

    protected $table = 'marks_grades';

    protected $fillable = [
        'tenant_id',
        'grade_scale_id',
        'name',
        'grade_point',
        'percent_from',
        'percent_to',
        'remarks',
        'created_by',
    ];

    protected static function booted(): void
    {
        // Defence in depth for the GradeScale lock: a band belonging to a scale
        // that has graded published results must not change or vanish through
        // single-model writes. (Mass query-builder deletes bypass model events,
        // which is why GradingSystemController also refuses to edit a locked
        // system before it ever reaches its bands()->delete().)
        $guard = function (self $band) {
            if ($band->scale()->withoutGlobalScopes()->first()?->isLocked()) {
                throw new \RuntimeException(
                    'This grading band belongs to a locked grading system (it has graded '
                    .'published results). Create a new version of the system instead.'
                );
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    public function scale(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GradeScale::class, 'grade_scale_id');
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }

    /** Bands for a scale (or all, when $scaleId is null). */
    public static function getRecord(?int $scaleId = null)
    {
        if (! Schema::hasTable('marks_grades')) {
            return collect();
        }

        return self::select('marks_grades.*', 'users.name as created_name', 'users.last_name as created_last_name')
            ->leftJoin('users', 'users.id', '=', 'marks_grades.created_by')
            ->when($scaleId !== null, fn ($q) => $q->where('marks_grades.grade_scale_id', $scaleId))
            ->orderByDesc('marks_grades.percent_from')
            ->get();
    }

    public static function getGrade($percent, ?int $scaleId = null): string
    {
        $row = self::when($scaleId !== null, fn ($q) => $q->where('grade_scale_id', $scaleId))
            ->where('percent_from', '<=', $percent)
            ->where('percent_to', '>=', $percent)
            ->first();

        return $row?->name ?? '';
    }
}
