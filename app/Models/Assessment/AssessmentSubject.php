<?php

namespace App\Models\Assessment;

use App\Models\Subject;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One master subject configured for one assessment.
 *
 * This is where the mark scheme lives — deliberately NOT on the assessment, so
 * different subjects in the same exam can carry different full/pass marks
 * (a 100-mark Maths paper and a 50-mark Health paper cannot share one rule).
 *
 * `pass_marks` is nullable on purpose: Pass/Fail is optional, and a school that
 * only records marks must never be forced to invent a threshold.
 */
class AssessmentSubject extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_subjects';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'class_id', 'section_id', 'program_level_id', 'subject_id',
        'full_marks', 'pass_marks', 'credit_hours',
        'is_optional', 'counts_toward_total', 'counts_toward_gpa', 'counts_toward_rank',
        'sort_order',
    ];

    /** In-memory defaults — see the note on Assessment::$attributes. */
    protected $attributes = [
        'full_marks'          => 100,
        'is_optional'         => false,
        'counts_toward_total' => true,
        'counts_toward_gpa'   => true,
        'counts_toward_rank'  => true,
        'sort_order'          => 0,
    ];

    protected $casts = [
        'class_id'            => 'integer',
        'program_level_id'    => 'integer',
        'section_id'          => 'integer',
        'full_marks'          => 'decimal:2',
        'pass_marks'          => 'decimal:2',
        'credit_hours'        => 'decimal:2',
        'is_optional'         => 'boolean',
        'counts_toward_total' => 'boolean',
        'counts_toward_gpa'   => 'boolean',
        'counts_toward_rank'  => 'boolean',
        'sort_order'          => 'integer',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /** The class that studies this subject on this exam. */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ClassModel::class, 'class_id');
    }

    /**
     * Subjects belonging to one class of the exam.
     *
     * A null class_id means "every class on this exam" — the shape rows had
     * before subjects were keyed by class, and still what a single-class exam
     * created by hand looks like. Those must keep appearing for every class,
     * or an old exam would show an empty subject list.
     */
    public function scopeForClass($query, ?int $classId)
    {
        if ($classId === null) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('class_id', $classId)
            // A row with neither a class nor a level is a legacy "every class
            // on this exam" row and still belongs here. One with a LEVEL is a
            // higher-ed paper and does not — it also has a null class_id, and
            // being lenient about that would put a Bachelor's paper on a Class
            // 10 marks grid.
            ->orWhere(fn ($legacy) => $legacy->whereNull('class_id')->whereNull('program_level_id')));
    }

    /**
     * Subjects belonging to one higher-education level of the exam.
     *
     * Deliberately strict where forClass() is lenient: there are no legacy
     * level-less HE rows to be kind to, so a null level means "not an HE
     * subject" rather than "every level".
     */
    public function scopeForLevel($query, ?int $levelId)
    {
        return $levelId === null ? $query : $query->where('program_level_id', $levelId);
    }

    /**
     * Whichever of the two a screen is looking at.
     *
     * Every screen that shows subjects — routine, marks grid, ledger — asks the
     * same question in the same words, so neither branch can drift.
     */
    public function scopeForScope($query, ?int $classId, ?int $levelId = null)
    {
        return $levelId ? $query->forLevel($levelId) : $query->forClass($classId);
    }

    /** The programme level whose subject this is, when it is an HE paper. */
    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\ProgramLevel::class, 'program_level_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(AssessmentComponent::class, 'assessment_subject_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** A subject with no components is entered as a single total. */
    public function hasComponents(): bool
    {
        return $this->components()->exists();
    }

    /** Pass/Fail only applies where the school configured a threshold. */
    public function hasPassRule(): bool
    {
        return $this->pass_marks !== null;
    }

    /**
     * Full marks derived from components when they exist, else the subject's own
     * value. Keeping this in one place stops entry, ledger and marksheet from
     * disagreeing about the denominator.
     */
    public function effectiveFullMarks(): float
    {
        // Sum in PHP when components are already loaded. This is called once
        // per student per subject during a calculation, so a SUM() query here
        // was thousands of round trips on a school-sized exam — and the caller
        // has always eager-loaded the relation anyway.
        $fromComponents = $this->relationLoaded('components')
            ? (float) $this->components->sum('full_marks')
            : (float) $this->components()->sum('full_marks');

        return $fromComponents > 0 ? $fromComponents : (float) $this->full_marks;
    }
}
