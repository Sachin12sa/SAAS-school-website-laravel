<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAttendanceModel extends Model
{
    use HasTenantScope;

    protected $table = 'teacher_attendances';

    protected $fillable = [
        'tenant_id',
        'teacher_id',
        'attendance_date',
        'attendance_type',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'attendance_type' => 'integer',   // tinyInt — ensure strict comparisons work
    ];

    // ── Relations ──────────────────────────────────────────────────────────

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    public const TYPES = [
        1 => ['label' => 'Present', 'color' => 'success', 'icon' => 'bi-check-circle-fill'],
        2 => ['label' => 'Absent', 'color' => 'danger', 'icon' => 'bi-x-circle-fill'],
        3 => ['label' => 'Late', 'color' => 'warning', 'icon' => 'bi-clock-fill'],
        4 => ['label' => 'Half Day', 'color' => 'info', 'icon' => 'bi-circle-half'],
    ];

    /**
     * Return the attendance label for a type integer.
     */
    public static function typeLabel(int $type): string
    {
        return match ($type) {
            1 => 'Present',
            2 => 'Absent',
            3 => 'Late',
            4 => 'Half Day',
            default => 'Unknown',
        };
    }

    public static function typeMeta(?int $type): array
    {
        return self::TYPES[(int) $type] ?? ['label' => 'Unknown', 'color' => 'secondary', 'icon' => 'bi-question-circle'];
    }

    /**
     * Fetch a single attendance record for a teacher on a date.
     */
    public static function getAttendance(int $teacherId, string $date): ?self
    {
        return static::where('teacher_id', $teacherId)
                     ->where('attendance_date', $date)
                     ->first();
    }
}
