<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Marks Register Model
 *
 * SECURITY FIX: Added HasTenantScope — previously all tenants' marks were
 * visible to every tenant (critical multi-tenant data leak).
 *
 * tenant_id must be added to the marks_registers table before this model
 * is deployed. Run: php artisan migrate
 * (Migration: 2026_05_01_000001_add_tenant_id_to_exam_and_marks_tables.php)
 */
class MarksRegisterModel extends Model
{
    use HasTenantScope;

    protected $table = 'marks_registers';

    protected $fillable = [
        'tenant_id',
        'student_id',
        'exam_schedule_id',
        'exam_id',
        'class_id',
        'class_work',
        'home_work',
        'test_work',
        'exam',
        'theory_obtained',
        'practical_obtained',
        'is_absent',
        'is_locked',
        'locked_by',
        'locked_at',
        'full_mark',
        'passing_mark',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_absent'          => 'boolean',
            'is_locked'          => 'boolean',
            'locked_at'          => 'datetime',
            'theory_obtained'    => 'float',
            'practical_obtained' => 'float',
            'full_mark'          => 'integer',
            'passing_mark'       => 'integer',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(ExamModel::class, 'exam_id');
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamScheduleModel::class, 'exam_schedule_id');
    }

    public function subject(): BelongsTo
    {
        // Convenience: reach the subject through the exam schedule
        return $this->hasOneThrough(Subject::class, ExamScheduleModel::class, 'id', 'id', 'exam_schedule_id', 'subject_id');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ══════════════════════════════════════════════════════════════════════
    // ACCESSORS
    // ══════════════════════════════════════════════════════════════════════

    /** Total marks obtained (theory + practical). */
    public function getTotalObtainedAttribute(): float
    {
        return (float) $this->theory_obtained + (float) $this->practical_obtained;
    }

    /** Whether the student passed this subject. */
    public function getIsPassAttribute(): bool
    {
        if ($this->is_absent) {
            return false;
        }
        return $this->total_obtained >= (float) $this->passing_mark;
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * All marks for a class + exam, keyed by "student_id_examScheduleId".
     * Used in the marks-entry blade to pre-fill existing values.
     */
    public static function getRegisterMarks(int $class_id, int $exam_id)
    {
        return self::where('class_id', $class_id)
            ->where('exam_id', $exam_id)
            ->get()
            ->keyBy(fn ($item) => $item->student_id . '_' . $item->exam_schedule_id);
    }

    /**
     * Distinct exams that have marks for a student — for the student result page.
     */
    public static function getExam(int $student_id)
    {
        if (! Schema::hasTable('marks_registers') || ! Schema::hasTable('exams')) {
            return collect();
        }

        return self::select(
            'marks_registers.exam_id',
            'marks_registers.student_id',
            'exams.name as exam_name',
        )
        ->join('exams', 'exams.id', '=', 'marks_registers.exam_id')
        ->where('marks_registers.student_id', $student_id)
        ->where('exams.is_publish', 1)
        ->where('exams.is_delete', 0)
        ->groupBy('marks_registers.exam_id', 'marks_registers.student_id', 'exams.name')
        ->get();
    }

    /**
     * All subject marks for a student's exam — used to render result cards.
     */
    public static function getExamSubject(int $exam_id, int $student_id)
    {
        if (! Schema::hasTable('marks_registers') || ! Schema::hasTable('exam_schedules') || ! Schema::hasTable('subjects')) {
            return collect();
        }

        return self::select(
            'marks_registers.*',
            'exams.name                  as exam_name',
            'subjects.name               as subject_name',
            'subjects.credit_hour',
            'subjects.theory_credit_hour',
            'subjects.practical_credit_hour',
            'exam_schedules.theory_full_marks',
            'exam_schedules.theory_pass_marks',
            'exam_schedules.practical_full_marks',
            'exam_schedules.practical_pass_marks',
            'exam_schedules.full_mark',
            'exam_schedules.passing_mark',
        )
        ->join('exams', 'exams.id', '=', 'marks_registers.exam_id')
        ->join('exam_schedules', 'exam_schedules.id', '=', 'marks_registers.exam_schedule_id')
        ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
        ->where('exams.is_publish', 1)
        ->where('exams.is_delete', 0)
        ->where('marks_registers.exam_id', $exam_id)
        ->where('marks_registers.student_id', $student_id)
        ->get();
    }
}
