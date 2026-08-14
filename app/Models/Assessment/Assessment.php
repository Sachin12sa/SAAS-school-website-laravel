<?php

namespace App\Models\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\AcademicSessionModel;
use App\Models\ExamTerm;
use App\Models\GradeScale;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An assessment — the V2 generalisation of a V1 `exam`.
 *
 * One row covers any assessment kind (examination, CAS, evaluation, practical,
 * project, entrance, semester …). The `type` drives which entry model and which
 * configuration applies; the result pipeline is shared by all of them.
 *
 * Status transitions are owned by ResultGovernanceService — never set `status`
 * directly from a controller.
 */
class Assessment extends Model
{
    use HasTenantScope;

    protected $table = 'assessments';

    /** How a combined assessment folds its sources together (V2 spec §12). */
    public const COMBINATION_METHODS = [
        'weighted'         => 'Weighted (e.g. base 30% + current 70%)',
        'aggregate'        => 'Aggregate (add the marks together)',
        'average'          => 'Average of the sources',
        'best_of'          => 'Best of the sources',
        'current_previous' => 'Current, falling back to previous',
    ];

    protected $fillable = [
        'tenant_id', 'type', 'assessment_type_id', 'name', 'code', 'description',
        'academic_session_id', 'exam_term_id', 'combination_method',
        'parent_assessment_id', 'retake_kind', 'retake_policy',
        'status', 'calculated_at', 'verified_at', 'approved_at', 'published_at',
        'verified_by', 'approved_by', 'published_by',
        'entry_locked_at', 'entry_locked_by',
        'default_theory_full', 'default_theory_pass',
        'default_practical_full', 'default_practical_pass',
        'grading_system_id', 'calculation_profile_id', 'pass_rule_id',
        'gpa_rule_id', 'ranking_rule_id', 'remark_rule_id',
        'start_date', 'end_date', 'result_date',
        'created_by', 'is_delete',
    ];

    /**
     * Model-level defaults so a freshly instantiated Assessment is already
     * valid in memory. Relying on the database defaults alone leaves `status`
     * null until the model is refreshed, which would make every lifecycle check
     * fall over on a just-created record.
     */
    protected $attributes = [
        'type'      => 'examination',
        'status'    => 'draft',
        'is_delete' => false,
    ];

    protected $casts = [
        'entry_locked_at' => 'datetime',
        'type'          => AssessmentType::class,
        'status'        => AssessmentStatus::class,
        'start_date'    => 'date',
        'end_date'      => 'date',
        'result_date'   => 'date',
        'calculated_at' => 'datetime',
        'verified_at'   => 'datetime',
        'approved_at'   => 'datetime',
        'published_at'  => 'datetime',
        'is_delete'     => 'boolean',
    ];

    /**
     * The mark scheme every subject of this assessment falls back to.
     *
     * V1's ExamModel::markScheme() in V2 terms. Returns null when the school
     * has not set one, in which case each subject uses its own marks from the
     * subject master — the increment-23 behaviour, unchanged.
     *
     * Pass marks derive at the Nepali conventional rates when a full mark is
     * given without one: 35% theory, 40% practical, exactly as V1 did.
     *
     * @return array{theory_full:?float, theory_pass:?float, practical_full:?float, practical_pass:?float}|null
     */
    public function defaultMarkScheme(): ?array
    {
        $tFull = $this->default_theory_full;
        $pFull = $this->default_practical_full;

        if ($tFull === null && $pFull === null) {
            return null;
        }

        $tFull = $tFull !== null ? (float) $tFull : null;
        $pFull = $pFull !== null ? (float) $pFull : null;

        return [
            'theory_full'    => $tFull,
            'theory_pass'    => $this->default_theory_pass !== null
                ? (float) $this->default_theory_pass
                : ($tFull !== null ? round($tFull * 0.35, 2) : null),
            'practical_full' => $pFull,
            'practical_pass' => $this->default_practical_pass !== null
                ? (float) $this->default_practical_pass
                : ($pFull !== null ? round($pFull * 0.40, 2) : null),
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    /** The sittings scheduled for this assessment. */
    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class, 'assessment_id');
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(AssessmentScope::class, 'assessment_id');
    }

    /** The assessments feeding this one, when it is a combined assessment. */
    public function sources(): HasMany
    {
        return $this->hasMany(AssessmentSource::class, 'assessment_id')
            ->orderByDesc('is_base')->orderBy('sort_order')->orderBy('id');
    }

    /** Combined assessments that consume THIS one — used to cascade corrections. */
    public function dependents(): HasMany
    {
        return $this->hasMany(AssessmentSource::class, 'source_assessment_id');
    }

    /** The sitting this assessment repeats, when it is a supplementary/improvement. */
    public function parentAssessment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_assessment_id');
    }

    /** Retakes of this sitting. */
    public function retakes(): HasMany
    {
        return $this->hasMany(self::class, 'parent_assessment_id');
    }

    public function isRetake(): bool
    {
        return $this->parent_assessment_id !== null;
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(AssessmentSubject::class, 'assessment_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(ExamTerm::class, 'exam_term_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    /**
     * The grading system in force. Points at `grade_scales` today; when the
     * versioned `grading_systems` table lands this relationship moves with it
     * and nothing else has to change.
     */
    public function gradingSystem(): BelongsTo
    {
        return $this->belongsTo(GradeScale::class, 'grading_system_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_delete', false);
    }

    /**
     * What a school is actually working on.
     *
     * Archived exams keep their results and stay readable; they just stop
     * filling the queues. Every hub uses this so "current" means the same
     * thing on all of them.
     */
    /**
     * The school's own word for this assessment's type.
     *
     * Falls back to the engine's built-in label whenever no configured row was
     * chosen — assessments created before the type table existed, and any row
     * a school later deleted. A screen that prints nothing because a lookup
     * missed is worse than one that prints our word for it.
     */
    public function typeLabel(): string
    {
        return $this->typeSetting?->label ?: $this->type->label();
    }

    public function typeSetting(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AssessmentTypeSetting::class, 'assessment_type_id');
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->where('is_delete', false)
            ->where('status', '!=', AssessmentStatus::Archived->value);
    }

    public function scopeOfType(Builder $q, AssessmentType $type): Builder
    {
        return $q->where('type', $type->value);
    }

    /** Only what students and guardians may see. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', AssessmentStatus::Published->value);
    }

    public function scopeForSession(Builder $q, ?int $sessionId): Builder
    {
        return $sessionId ? $q->where('academic_session_id', $sessionId) : $q;
    }

    // ── State helpers (read-only; transitions live in the governance service) ─

    public function isPublished(): bool
    {
        return $this->status === AssessmentStatus::Published;
    }

    /** Entry is frozen once anyone has verified the results. */
    /**
     * Locked by the lifecycle, OR closed deliberately by the school.
     *
     * Two independent facts, deliberately not folded into one enum: an
     * assessment can be Draft with entry closed (marks collected, nothing
     * calculated yet), and it can be Calculated with entry briefly reopened to
     * fix a single mark before verification.
     */
    public function isLockedForEntry(): bool
    {
        return $this->status->isLockedForEntry() || $this->entryIsLocked();
    }

    /** Closed by an explicit lock, rather than by the result lifecycle. */
    public function entryIsLocked(): bool
    {
        return $this->entry_locked_at !== null;
    }

    public function canTransitionTo(AssessmentStatus $target): bool
    {
        return $this->status->canTransitionTo($target);
    }

    /** Indicator/level entry (CAS, Evaluation) vs numeric marks entry. */
    public function usesIndicatorEntry(): bool
    {
        return $this->type->usesIndicatorEntry();
    }

    /**
     * The students sitting this assessment, from its scope rows. A scope with
     * no section covers the whole class. Shared by the entry grid, seating and
     * exam attendance so the three can never disagree about who is in the room.
     */
    /**
     * @param  int|null  $classId    narrow to one of the scoped classes.
     * @param  int|null  $sectionId  narrow to one section of the scoped classes.
     *   V1's marks register had this filter and V2 did not, so entering marks
     *   for section A of a 120-student class meant scrolling past the other
     *   eighty. It narrows the LIST only — it never widens the roster.
     */
    public function enrolledStudents(?int $sectionId = null, ?int $classId = null): \Illuminate\Support\Collection
    {
        $query = $this->enrolledStudentsQuery($sectionId, $classId);

        return $query === null
            ? collect()
            : $query->get(['id', 'name', 'last_name', 'roll_number', 'admission_number', 'class_id', 'section_id']);
    }

    /**
     * The same roster as a query, for screens that must not load it all at once.
     *
     * The marks register renders every student against every subject. At 300
     * students it exhausted a 128 MB process building the HTML, and a real
     * secondary school is four times that — so the widest screens paginate off
     * this rather than calling enrolledStudents() and hoping.
     *
     * Null when the assessment covers no classes at all: there is no roster to
     * query, and returning an unfiltered User query would silently offer the
     * whole school.
     */
    public function enrolledStudentsQuery(?int $sectionId = null, ?int $classId = null): ?\Illuminate\Database\Eloquent\Builder
    {
        $scopes = $this->relationLoaded('scopes') ? $this->scopes : $this->scopes()->get();
        if ($scopes->isEmpty()) {
            return null;
        }

        return \App\Models\User::where('user_type', 3)
            ->where('is_delete', 0)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            // Both filters NARROW the scoped roster; neither can add a student
            // the assessment does not already cover.
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->where(function ($q) use ($scopes) {
                foreach ($scopes as $scope) {
                    // A higher-ed student has no class_id at all, so the school
                    // -class branch would compare class_id to null and match
                    // nobody. They are reached through their enrolment instead.
                    if ($scope->program_level_id) {
                        $q->orWhereIn('id', $this->higherEdStudentIds($scope));
                        continue;
                    }

                    $q->orWhere(function ($inner) use ($scope) {
                        $inner->where('class_id', $scope->class_id);
                        if ($scope->section_id) {
                            $inner->where('section_id', $scope->section_id);
                        }
                    });
                }
            })
            ->orderBy('roll_number')
            ->orderBy('name');
    }

    /**
     * The students enrolled on one higher-education level.
     *
     * A sub-query rather than a join, so it slots into the same orWhere chain
     * as the school-class branch and an assessment can legitimately cover both
     * — a school running Class 12 and a Bachelor's first semester in the same
     * exam week is ordinary here.
     *
     * Only current enrolments: a student who withdrew from the level is not
     * sitting its papers, and listing them would produce a roster the exam hall
     * disagrees with.
     */
    private function higherEdStudentIds(AssessmentScope $scope): \Illuminate\Database\Query\Builder
    {
        return \Illuminate\Support\Facades\DB::table('level_enrollments')
            ->join('program_enrollments', 'program_enrollments.id', '=', 'level_enrollments.program_enrollment_id')
            ->where('level_enrollments.program_level_id', $scope->program_level_id)
            ->where('level_enrollments.status', 'enrolled')
            ->where('program_enrollments.status', 'active')
            ->when($scope->batch_id, fn ($q) => $q->where('program_enrollments.batch_id', $scope->batch_id))
            ->when($scope->he_section_id, fn ($q) => $q->where('program_enrollments.he_section_id', $scope->he_section_id))
            ->select('program_enrollments.student_id');
    }
}
