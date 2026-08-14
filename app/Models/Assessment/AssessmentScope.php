<?php

namespace App\Models\Assessment;

use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who sits an assessment.
 *
 * One row per class (optionally narrowed to a section), or per higher-education
 * programme/batch. Kept separate from the assessment so a single exam can span
 * several classes without duplicating its configuration — the V1 approach of
 * pinning an exam to one class is what forced schools to create near-identical
 * exams per class.
 *
 * A row with `section_id = null` means the whole class.
 */
class AssessmentScope extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_scopes';

    protected $fillable = [
        'tenant_id', 'assessment_id',
        'class_id', 'section_id',
        'program_id', 'program_level_id', 'batch_id', 'he_section_id',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    /** Higher-education scopes are addressed by programme/batch, not class. */
    public function isHigherEd(): bool
    {
        return $this->program_id !== null || $this->program_level_id !== null;
    }

    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\ProgramLevel::class, 'program_level_id');
    }

    /**
     * What to call this scope on screen.
     *
     * One label for both kinds, because every screen that lists what an exam
     * covers wants to say it the same way whether it is Class 10 or the second
     * semester of a Bachelor's.
     */
    public function label(): string
    {
        if ($this->program_level_id) {
            $level = $this->programLevel;

            return trim(($level?->program->name ?? 'Programme').' — '.($level?->label ?? 'Level'));
        }

        return $this->classRoom->name ?? ('Class #'.$this->class_id);
    }

    /** Null section = the entire class sits this assessment. */
    public function coversWholeClass(): bool
    {
        return $this->class_id !== null && $this->section_id === null;
    }
}
