<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * Exam Schedule Model
 *
 * SECURITY FIX: Added HasTenantScope — previously all tenants' exam schedules
 * were visible to every tenant (critical multi-tenant data leak).
 *
 * BUG FIX: Active-subject filter added to getExamTimetable() and getSubject()
 * so that inactive / soft-deleted subjects no longer appear in exam schedules.
 *
 * STATUS CONVENTION (subjects): status = 0 → Active | 1 → Inactive
 */
class ExamScheduleModel extends Model
{
    use HasTenantScope;

    protected $table = 'exam_schedules';

    protected $fillable = [
        'tenant_id',
        'exam_id',
        'class_id',
        'section_id',
        'program_level_id',
        'batch_id',
        'exam_schedule_id',
        'subject_id',
        'exam_date',
        'start_time',
        'end_time',
        'room_number',
        'full_mark',
        'passing_mark',
        'theory_full_marks',
        'theory_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date'           => 'date',
            'theory_full_marks'   => 'integer',
            'theory_pass_marks'   => 'integer',
            'practical_full_marks' => 'integer',
            'practical_pass_marks' => 'integer',
            'full_mark'           => 'integer',
            'passing_mark'        => 'integer',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function exam(): BelongsTo
    {
        return $this->belongsTo(ExamModel::class, 'exam_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function marksRegisters(): HasMany
    {
        return $this->hasMany(MarksRegisterModel::class, 'exam_schedule_id');
    }

    // ══════════════════════════════════════════════════════════════════════
    // QUERY SCOPES
    // ══════════════════════════════════════════════════════════════════════

    /** Only schedules whose subject is active. */
    public function scopeActiveSubjects(Builder $q): Builder
    {
        return $q->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    public static function getSingle(int $id): ?self
    {
        return self::find($id);
    }

    public static function getSingleExamScheduleId(int $exam_schedule_id): ?self
    {
        return self::find($exam_schedule_id);
    }

    /**
     * Find one schedule entry by exam + class + subject (+ optional section).
     */
    public static function getRecordingSingle(
        int  $exam_id,
        int  $class_id,
        int  $subject_id,
        ?int $section_id = null
    ): ?self {
        $query = self::where('exam_id', $exam_id)
                     ->where('class_id', $class_id)
                     ->where('subject_id', $subject_id);

        if (! blank($section_id)) {
            $query->where('section_id', $section_id);
        }

        return $query->first();
    }

    /**
     * Distinct exams scheduled for a class — used for marks-entry dropdowns.
     */
    public static function getExam(int $class_id)
    {
        if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('exams')) {
            return collect();
        }

        return self::selectRaw('MIN(exam_schedules.id) as id, exam_schedules.exam_id, exam_schedules.class_id, exams.name as exam_name')
            ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
            ->where('exam_schedules.class_id', $class_id)
            ->groupBy('exam_schedules.exam_id', 'exam_schedules.class_id', 'exams.name')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Exams assigned to a teacher's classes — used in teacher marks-register.
     */
    public static function getExamTeacher(int $teacher_id)
    {
        // FIX: SELECT must match GROUP BY under MySQL strict mode.
        // Only select columns included in GROUP BY or aggregates.
        return self::select(
                'exam_schedules.exam_id',
                'exam_schedules.class_id',
                \DB::raw('MAX(exam_schedules.id) as id'),
                'exams.name as exam_name'
            )
            ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
            ->join('assign_class_teachers', 'assign_class_teachers.class_id', '=', 'exam_schedules.class_id')
            ->where('assign_class_teachers.teacher_id', $teacher_id)
            ->where('assign_class_teachers.is_delete', 0)
            ->groupBy('exam_schedules.exam_id', 'exam_schedules.class_id', 'exams.name')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Full exam timetable for a class — student-facing view.
     *
     * FIX: LEFT JOIN replaced with inner join on subjects so that
     * inactive / soft-deleted subjects are filtered out.
     */
    public static function getExamTimetable(int $exam_id, int $class_id)
    {
        if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects')) {
            return collect();
        }

        return self::select(
            'exam_schedules.*',
            'subjects.name                          as subject_name',
            'subjects.type                          as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'subjects.theory_full_marks             as subject_theory_full_marks',
            'subjects.theory_pass_marks             as subject_theory_pass_marks',
            'subjects.practical_full_marks          as subject_practical_full_marks',
            'subjects.practical_pass_marks          as subject_practical_pass_marks',
        )
        ->join('subjects', function ($join) {
            $join->on('subjects.id', '=', 'exam_schedules.subject_id')
                 ->where('subjects.status', 0)        // Active only
                 ->where('subjects.is_delete', 0);    // Not soft-deleted
        })
        ->where('exam_schedules.exam_id', $exam_id)
        ->where('exam_schedules.class_id', $class_id)
        ->orderBy('exam_schedules.exam_date')
        ->get();
    }

    /**
     * Upcoming exams for dashboard — closest exam first, max 5.
     */
    public static function getExamTimetableDashboard(?int $class_id)
    {
        // Higher-Ed students have no class_id → no class-based exam schedule.
        if ($class_id === null) {
            return collect();
        }

        if (! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects') || ! Schema::hasTable('exams')) {
            return collect();
        }

        return self::select(
            'exam_schedules.*',
            'subjects.name        as subject_name',
            'subjects.type        as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'exams.name           as exam_name',
        )
        ->join('subjects', function ($join) {
            $join->on('subjects.id', '=', 'exam_schedules.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
        ->where('exam_schedules.class_id', $class_id)
        ->where('exam_schedules.exam_date', '>=', date('Y-m-d'))
        ->orderBy('exam_schedules.exam_date')
        ->limit(5)
        ->get();
    }

    /**
     * Exam timetable for a teacher (all their assigned classes).
     */
    public static function getExamTimetableTeacher(int $teacher_id)
    {
        return self::select(
            'exam_schedules.*',
            'classes.name   as class_name',
            'subjects.name  as subject_name',
            'exams.name     as exam_name',
        )
        ->join('assign_class_teachers', 'assign_class_teachers.class_id', '=', 'exam_schedules.class_id')
        ->join('classes',  'classes.id',  '=', 'exam_schedules.class_id')
        ->join('subjects', function ($join) {
            $join->on('subjects.id', '=', 'exam_schedules.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
        ->where('assign_class_teachers.teacher_id', $teacher_id)
        ->get();
    }

    /**
     * Subject list for marks entry — filters to active subjects only.
     *
     * FIX: Inactive / soft-deleted subjects no longer appear in marks entry.
     */
    public static function getSubject(int $exam_id, int $class_id, ?int $section_id = null)
    {
        $query = self::select(
            'exam_schedules.*',
            'exam_schedules.id                      as exam_schedule_id',  // explicit alias — grade sheet keys on this
            'subjects.name                          as subject_name',
            'subjects.type                          as subject_type',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'subjects.theory_full_marks             as subject_theory_full_marks',
            'subjects.theory_pass_marks             as subject_theory_pass_marks',
            'subjects.practical_full_marks          as subject_practical_full_marks',
            'subjects.practical_pass_marks          as subject_practical_pass_marks',
        )
        ->join('subjects', function ($join) {
            $join->on('subjects.id', '=', 'exam_schedules.subject_id')
                 ->where('subjects.status', 0)
                 ->where('subjects.is_delete', 0);
        })
        ->where('exam_schedules.exam_id', $exam_id)
        ->where('exam_schedules.class_id', $class_id);

        if (! blank($section_id)) {
            $query->where(function ($sectionQuery) use ($section_id) {
                $sectionQuery->where('exam_schedules.section_id', $section_id)
                    ->orWhereNull('exam_schedules.section_id');
            });
        }

        return $query->get();
    }
}
