<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Student Attendance Model
 *
 * PATTERN FIX: Removed all Request::get() calls from static model methods.
 * Controllers must now pass filter arrays explicitly — keeps models decoupled
 * from the HTTP layer and makes methods unit-testable.
 */
class StudentAttendanceModel extends Model
{
    use HasTenantScope;

    protected $table = 'student_attendances';

    protected $fillable = [
        'tenant_id',
        'student_id',
        'class_id',
        'attendance_date',
        'attendance_type',
        'remarks',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'attendance_type' => 'integer',
        ];
    }

    /** Canonical attendance type metadata — single source of truth. */
    public const TYPES = [
        1 => ['label' => 'Present',  'color' => 'success', 'icon' => 'bi-check-circle-fill'],
        2 => ['label' => 'Absent',   'color' => 'danger',  'icon' => 'bi-x-circle-fill'],
        3 => ['label' => 'Late',     'color' => 'warning', 'icon' => 'bi-clock-fill'],
        4 => ['label' => 'Half Day', 'color' => 'info',    'icon' => 'bi-circle-half'],
    ];

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ══════════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════════

    public static function typeMeta(?int $type): array
    {
        return self::TYPES[(int) $type] ?? [
            'label' => 'Unknown',
            'color' => 'secondary',
            'icon'  => 'bi-question-circle',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // QUERY SCOPES
    // ══════════════════════════════════════════════════════════════════════

    public function scopeForClass(Builder $q, int $class_id): Builder
    {
        return $q->where('student_attendances.class_id', $class_id);
    }

    public function scopeForStudent(Builder $q, int $student_id): Builder
    {
        return $q->where('student_attendances.student_id', $student_id);
    }

    public function scopeOfType(Builder $q, ?int $type): Builder
    {
        return $type ? $q->where('student_attendances.attendance_type', $type) : $q;
    }

    public function scopeBetweenDates(Builder $q, ?string $from, ?string $to): Builder
    {
        if ($from) $q->where('student_attendances.attendance_date', '>=', $from);
        if ($to)   $q->where('student_attendances.attendance_date', '<=', $to);
        return $q;
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Check whether a student already has an attendance record for a given date.
     */
    public static function CheckAlreadyAttendance(int $student_id, int $class_id, string $attendance_date): ?self
    {
        return self::where('student_id', $student_id)
                   ->where('class_id', $class_id)
                   ->where('attendance_date', $attendance_date)
                   ->first();
    }

    /**
     * Admin attendance list with filters.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{class_id?: int, student_name?: string, start_attendance_date?: string, end_attendance_date?: string, attendance_type?: int} $filters
     */
    public static function getRecord(array $filters = [], int $perPage = 10)
    {
        $query = self::select(
            'student_attendances.*',
            'classes.name           as class_name',
            'student.name           as student_name',
            'student.last_name      as student_last_name',
            'created_by.name        as created_name',
            'created_by.last_name   as created_last_name',
        )
        ->leftJoin('classes',            'classes.id',    '=', 'student_attendances.class_id')
        ->join('users as student',       'student.id',    '=', 'student_attendances.student_id')
        ->leftJoin('users as created_by','created_by.id', '=', 'student_attendances.created_by');

        if (! empty($filters['class_id'])) {
            $query->where('student_attendances.class_id', $filters['class_id']);
        }
        if (! empty($filters['student_name'])) {
            $search = $filters['student_name'];
            $query->where(function ($q) use ($search) {
                $q->where('student.name',      'like', '%' . $search . '%')
                  ->orWhere('student.last_name','like', '%' . $search . '%');
            });
        }
        if (! empty($filters['start_attendance_date'])) {
            $query->where('student_attendances.attendance_date', '>=', $filters['start_attendance_date']);
        }
        if (! empty($filters['end_attendance_date'])) {
            $query->where('student_attendances.attendance_date', '<=', $filters['end_attendance_date']);
        }
        if (! empty($filters['attendance_type'])) {
            $query->where('student_attendances.attendance_type', $filters['attendance_type']);
        }

        return $query->orderByDesc('student_attendances.id')->paginate($perPage);
    }

    /**
     * Teacher attendance list — scoped to their assigned classes.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{class_id?: int, student_name?: string, attendance_date?: string, attendance_type?: int} $filters
     */
    public static function getRecordTeacher(int $teacher_id, array $filters = [], int $perPage = 15)
    {
        $query = self::select(
            'student_attendances.*',
            'classes.name           as class_name',
            'student.name           as student_name',
            'student.last_name      as student_last_name',
            'created_by.name        as created_name',
            'created_by.last_name   as created_last_name',
        )
        ->leftJoin('classes',               'classes.id',                     '=', 'student_attendances.class_id')
        ->join('assign_class_teachers',   'assign_class_teachers.class_id', '=', 'student_attendances.class_id')
        ->join('users as student',        'student.id',                     '=', 'student_attendances.student_id')
        ->leftJoin('users as created_by', 'created_by.id',                  '=', 'student_attendances.created_by')
        ->where('assign_class_teachers.teacher_id', $teacher_id)
        ->where('assign_class_teachers.is_delete',  0)
        ->where('assign_class_teachers.status',     0);

        if (! empty($filters['class_id'])) {
            $query->where('student_attendances.class_id', $filters['class_id']);
        }
        if (! empty($filters['student_name'])) {
            $search = $filters['student_name'];
            $query->where(function ($q) use ($search) {
                $q->where('student.name',      'like', '%' . $search . '%')
                  ->orWhere('student.last_name','like', '%' . $search . '%');
            });
        }
        if (! empty($filters['attendance_date'])) {
            $query->whereDate('student_attendances.attendance_date', $filters['attendance_date']);
        }
        if (! empty($filters['attendance_type'])) {
            $query->where('student_attendances.attendance_type', $filters['attendance_type']);
        }

        return $query->orderByDesc('student_attendances.id')->paginate($perPage);
    }

    /**
     * Student's own attendance history.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{attendance_date?: string, attendance_type?: int} $filters
     */
    public static function getRecordStudent(int $student_id, array $filters = [], int $perPage = 15)
    {
        $query = self::select(
            'student_attendances.*',
            'classes.name       as class_name',
            'student.name       as student_name',
            'student.last_name  as student_last_name',
        )
        ->leftJoin('classes',      'classes.id',  '=', 'student_attendances.class_id')
        ->join('users as student', 'student.id',  '=', 'student_attendances.student_id')
        ->where('student_attendances.student_id', $student_id);

        if (! empty($filters['attendance_date'])) {
            $query->whereDate('student_attendances.attendance_date', $filters['attendance_date']);
        }
        if (! empty($filters['attendance_type'])) {
            $query->where('student_attendances.attendance_type', $filters['attendance_type']);
        }

        return $query->orderByDesc('student_attendances.attendance_date')->paginate($perPage);
    }

    /**
     * Distinct classes a student has attendance records in.
     */
    public static function getMyClassStudent(int $student_id)
    {
        return self::select(
            'student_attendances.class_id',
            'classes.name as class_name',
        )
        ->leftJoin('classes', 'classes.id', '=', 'student_attendances.class_id')
        ->where('student_attendances.student_id', $student_id)
        ->distinct()
        ->get();
    }

    /**
     * Attendance summary per type for a student in a date range.
     * Returns an array: ['Present' => 20, 'Absent' => 3, ...]
     */
    public static function getSummary(int $student_id, ?string $from = null, ?string $to = null): array
    {
        $rows = self::selectRaw('attendance_type, COUNT(*) as total')
            ->where('student_id', $student_id)
            ->when($from, fn ($q) => $q->where('attendance_date', '>=', $from))
            ->when($to,   fn ($q) => $q->where('attendance_date', '<=', $to))
            ->groupBy('attendance_type')
            ->get()
            ->keyBy('attendance_type');

        $summary = [];
        foreach (self::TYPES as $key => $meta) {
            $summary[$meta['label']] = (int) ($rows[$key]->total ?? 0);
        }

        return $summary;
    }
}
