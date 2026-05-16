<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Subject Timetable
 *
 * STATUS CONVENTION:  subjects.status = 0 → Active | 1 → Inactive
 * is_break = 1 means the slot is a break/free period (no subject/teacher).
 *
 * BUG FIX: All query methods now JOIN subjects and filter
 * subjects.status = 0 AND subjects.is_delete = 0 so that
 * inactive / soft-deleted subjects never appear in timetables.
 */
class ClassSubjectTimetableModel extends Model
{
    use HasTenantScope;

    protected $table = 'class_subject_timetables';

    protected $fillable = [
        'tenant_id',
        'class_id',
        'subject_id',
        'section_id',
        'teacher_id',
        'week_id',
        'time_slot_id',
        'classroom_id',
        'start_time',
        'end_time',
        'room_number',
        'is_break',
        'title',
        'schedule_type',
        'effective_date',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_break' => 'boolean',
            'effective_date' => 'date',
            'ends_at' => 'date',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function physicalRoom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    // ══════════════════════════════════════════════════════════════════════
    // QUERY SCOPES
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Only slots whose subject is active (status=0, is_delete=0).
     * Slots marked is_break=1 have no subject and are excluded here.
     */
    public function scopeWithActiveSubject(Builder $q): Builder
    {
        return $q->join('subjects', 'subjects.id', '=', 'class_subject_timetables.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Find one timetable slot — used when building/editing a timetable.
     * Does NOT filter by subject status here because the admin may need to
     * see / correct orphaned slots.
     */
    public static function getRecordClassSubject(
        int $class_id,
        ?int $section_id,
        int $subject_id,
        int $week_id
    ): ?self {
        $query = self::where('class_id', $class_id)
            ->where('subject_id', $subject_id)
            ->where('week_id', $week_id);

        if (! empty($section_id)) {
            $query->where('section_id', $section_id);
        } else {
            $query->whereNull('section_id');
        }

        return $query->first();
    }

    /**
     * All timetable slots for a class + subject combination.
     *
     * FIX: Now filters out inactive / soft-deleted subjects.
     */
    public static function getAllRecordClassSubject(int $class_id, int $subject_id)
    {
        return self::select('class_subject_timetables.*')
            ->join('subjects', 'subjects.id', '=', 'class_subject_timetables.subject_id')
            ->where('class_subject_timetables.class_id', $class_id)
            ->where('class_subject_timetables.subject_id', $subject_id)
            ->where('subjects.status', 0)
            ->where('subjects.is_delete', 0)
            ->get();
    }

    /**
     * Full timetable grid for a class (and optional section).
     * Returns only active subjects + break slots.
     * Used by student-facing timetable view.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getTimetable(int $class_id, ?int $section_id = null)
    {
        $query = self::select(
            'class_subject_timetables.*',
            'subjects.name       as subject_name',
            'subjects.type       as subject_type',
            'subjects.code       as subject_code',
            'users.name          as teacher_name',
            'users.last_name     as teacher_last_name',
            'users.profile_pic   as teacher_pic',
        )
        ->leftJoin('subjects', function ($join) {
            $join->on('subjects.id', '=', 'class_subject_timetables.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->leftJoin('users', 'users.id', '=', 'class_subject_timetables.teacher_id')
        ->where('class_subject_timetables.class_id', $class_id)
        // Exclude slots whose subject has been deactivated (leftJoin → subjects.id is NULL for inactive)
        ->where(function ($q) {
            $q->where('class_subject_timetables.is_break', 1)
              ->orWhereNotNull('subjects.id');
        });

        if (! empty($section_id)) {
            $query->where('class_subject_timetables.section_id', $section_id);
        }

        return $query->orderBy('class_subject_timetables.week_id')
                     ->orderBy('class_subject_timetables.start_time')
                     ->get();
    }

    /**
     * Timetable for a specific teacher — returns only their active subject slots.
     */
    public static function getTeacherTimetable(int $teacher_id)
    {
        return self::select(
            'class_subject_timetables.*',
            'subjects.name      as subject_name',
            'subjects.type      as subject_type',
            'classes.name       as class_name',
            'class_sections.name as section_name',
        )
        ->join('subjects', function ($join) {
            $join->on('subjects.id', '=', 'class_subject_timetables.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->join('classes', 'classes.id', '=', 'class_subject_timetables.class_id')
        ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subject_timetables.section_id')
        ->where('class_subject_timetables.teacher_id', $teacher_id)
        ->orderBy('class_subject_timetables.week_id')
        ->orderBy('class_subject_timetables.start_time')
        ->get();
    }

    /**
     * Today's timetable for a class — used on student/teacher dashboard.
     * Filters by current day-of-week (1=Mon … 7=Sun matching week_id).
     */
    public static function getTodayTimetable(int $class_id, ?int $section_id = null)
    {
        // Map PHP date('N') (ISO day: 1=Mon, 7=Sun) to your week_id column.
        $weekId = (int) date('N');

        $query = self::select(
            'class_subject_timetables.*',
            'subjects.name     as subject_name',
            'subjects.type     as subject_type',
            'users.name        as teacher_name',
            'users.last_name   as teacher_last_name',
        )
        ->leftJoin('subjects', function ($join) {
            $join->on('subjects.id', '=', 'class_subject_timetables.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->leftJoin('users', 'users.id', '=', 'class_subject_timetables.teacher_id')
        ->where('class_subject_timetables.class_id', $class_id)
        ->where('class_subject_timetables.week_id', $weekId)
        ->where(function ($q) {
            $q->where('class_subject_timetables.is_break', 1)
              ->orWhereNotNull('subjects.id');
        });

        if (! empty($section_id)) {
            $query->where('class_subject_timetables.section_id', $section_id);
        }

        return $query->orderBy('class_subject_timetables.start_time')->get();
    }
}
