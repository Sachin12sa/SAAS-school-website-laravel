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
        'name',
        'grade_point',
        'percent_from',
        'percent_to',
        'remarks',
        'created_by',
    ];

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }

    public static function getRecord()
    {
        if (! Schema::hasTable('marks_grades')) {
            return collect();
        }

        return self::select('marks_grades.*', 'users.name as created_name', 'users.last_name as created_last_name')
            ->leftJoin('users', 'users.id', '=', 'marks_grades.created_by')
            ->orderByDesc('marks_grades.percent_from')
            ->get();
    }

    public static function getGrade($percent): string
    {
        $row = self::where('percent_from', '<=', $percent)
            ->where('percent_to', '>=', $percent)
            ->first();

        return $row?->name ?? '';
    }
}
