<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamModel extends Model
{
    use HasTenantScope;

    protected $table = 'exams';

    protected $fillable = [
        'tenant_id',
        'academic_session_id',
        'name',
        'exam_term_id',
        'exam_type',
        'exam_category',
        'grading_system',
        'scope_type',
        'start_date',
        'end_date',
        'result_date',
        'description',
        'mark_distribution',
        'note',
        'is_publish',
        'created_by',
        'is_delete',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'result_date' => 'date',
        'is_publish'  => 'boolean',
        'is_delete'   => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function examTerm(): BelongsTo
    {
        return $this->belongsTo(ExamTerm::class, 'exam_term_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamScheduleModel::class, 'exam_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Components that make up this combined exam */
    public function weightages(): HasMany
    {
        return $this->hasMany(ExamWeightage::class, 'exam_id');
    }

    /** Combined exams this exam feeds into */
    public function usedInCombined(): HasMany
    {
        return $this->hasMany(ExamWeightage::class, 'component_exam_id');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Human-readable label for exam_category */
    public function categoryLabel(): string
    {
        return match ($this->exam_category) {
            'terminal'            => 'Terminal / Period',
            'combined'            => 'Combined (Weighted)',
            'semester'            => 'Semester Final',
            'practical'           => 'Practical / Lab',
            'internal_assessment' => 'Internal Assessment',
            'evaluation'          => 'General Evaluation',
            'selective'           => 'Selective / Entrance',
            'back'                => 'Back Exam (Re-sit)',
            default               => ucfirst($this->exam_category ?? 'Standard'),
        };
    }

    /** Bootstrap color for category badge */
    public function categoryColor(): string
    {
        return match ($this->exam_category) {
            'combined'            => 'purple',
            'semester'            => 'info',
            'practical'           => 'teal',
            'internal_assessment' => 'orange',
            'evaluation'          => 'secondary',
            'selective'           => 'indigo',
            'back'                => 'danger',
            default               => 'primary',  // terminal
        };
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }

    /**
     * Paginated exam list for admin.
     *
     * @param  array{name?: string, note?: string, date?: string, academic_session_id?: int, category?: string} $filters
     */
    public static function getRecord(array $filters = [])
    {
        return self::select(
                'exams.*',
                'users.name      as created_name',
                'users.last_name as created_last_name',
                'exam_terms.name as term_name',
            )
            ->leftJoin('users',      'users.id',      '=', 'exams.created_by')
            ->leftJoin('exam_terms', 'exam_terms.id', '=', 'exams.exam_term_id')
            ->where('exams.is_delete', 0)
            ->when(! empty($filters['name']),
                fn ($q) => $q->where('exams.name', 'like', '%' . $filters['name'] . '%'))
            ->when(! empty($filters['note']),
                fn ($q) => $q->where('exams.note', 'like', '%' . $filters['note'] . '%'))
            ->when(! empty($filters['date']),
                fn ($q) => $q->whereDate('exams.created_at', $filters['date']))
            ->when(! empty($filters['academic_session_id']),
                fn ($q) => $q->where('exams.academic_session_id', $filters['academic_session_id']))
            ->when(! empty($filters['category']),
                fn ($q) => $q->where('exams.exam_category', $filters['category']))
            ->orderByDesc('exams.id')
            ->paginate(10);

        // Eager-load weightage counts for combined exams (1 extra query, no N+1)
        $result->getCollection()->loadCount(['weightages as component_count' => function ($q) {
            $q->where('weightage', '>', 0);
        }]);

        return $result;
    }

    /**
     * All active exams — optionally scoped to an academic session.
     *
     * @param  int|null $academicSessionId  Null = all sessions (legacy).
     */
    public static function getExam(?int $academicSessionId = null)
    {
        return self::where('is_delete', 0)
            ->when($academicSessionId,
                fn ($q) => $q->where('academic_session_id', $academicSessionId))
            ->orderBy('id', 'asc')
            ->get();
    }
}
