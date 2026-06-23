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
        'grade_scale_id',
        'scope_type',
        'start_date',
        'end_date',
        'result_date',
        'description',
        'mark_distribution',
        'theory_full_marks',
        'theory_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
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
        'theory_full_marks'    => 'integer',
        'practical_full_marks' => 'integer',
        'theory_pass_marks'    => 'decimal:2',
        'practical_pass_marks' => 'decimal:2',
    ];

    /**
     * The grading system new exams default to — School Settings →
     * default_grading_system, validated against the systems the exam form
     * actually offers (falls back to NEB Marks + Grade). 'letter' is excluded
     * because the exam form has no letter-only option.
     */
    public static function defaultGradingSystem(): string
    {
        $supported = ['neb_marks_grade', 'neb_marks', 'neb_gpa', 'percentage'];

        try {
            $configured = (string) SiteSetting::get('default_grading_system', '');
        } catch (\Throwable) {
            $configured = '';
        }

        return in_array($configured, $supported, true) ? $configured : 'neb_marks_grade';
    }

    /** System default split when an exam has no scheme configured. */
    public const DEFAULT_SCHEME = [
        'theory_full'    => 75.0,
        'theory_pass'    => 26.25,  // 35% of 75
        'practical_full' => 25.0,
        'practical_pass' => 10.0,   // 40% of 25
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

    /** The grade scale this exam grades against (null = tenant default). */
    public function gradeScale(): BelongsTo
    {
        return $this->belongsTo(GradeScale::class, 'grade_scale_id');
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

    /**
     * The exam's mark scheme — Theory full/pass + Internal/Practical full/pass.
     *
     * This is THE source of truth for every subject in the Marks Register and
     * Grade Sheet. When the exam has no scheme configured (both full columns
     * null), the system default Theory 75 / Internal 25 applies.
     *
     * @return array{theory_full: float, theory_pass: float, practical_full: float, practical_pass: float, is_default: bool}
     */
    public function markScheme(): array
    {
        $tFull = $this->theory_full_marks;
        $pFull = $this->practical_full_marks;

        if ($tFull === null && $pFull === null) {
            return self::DEFAULT_SCHEME + ['is_default' => true];
        }

        $tFull = (float) ($tFull ?? 0);
        $pFull = (float) ($pFull ?? 0);

        return [
            'theory_full'    => $tFull,
            'theory_pass'    => $this->theory_pass_marks !== null ? (float) $this->theory_pass_marks : round($tFull * 0.35, 2),
            'practical_full' => $pFull,
            'practical_pass' => $this->practical_pass_marks !== null ? (float) $this->practical_pass_marks : round($pFull * 0.40, 2),
            'is_default'     => false,
        ];
    }

    /** Compact human-readable label of the scheme — for lists/badges. */
    public function markSchemeLabel(): string
    {
        $s = $this->markScheme();
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');

        return 'Theory ' . $fmt($s['theory_full']) . '/' . $fmt($s['theory_pass'])
            . ' · Internal ' . $fmt($s['practical_full']) . '/' . $fmt($s['practical_pass']);
    }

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
