<?php

namespace App\Models\Cas;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A learning-outcome indicator (सिकाइ उपलब्धि सूचक) inside a curriculum unit.
 * The atomic thing a teacher rates 1-4 for each student.
 */
class LearningOutcome extends Model
{
    use HasTenantScope;

    protected $table = 'learning_outcomes';

    protected $fillable = [
        'tenant_id', 'curriculum_unit_id', 'content_area', 'description',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(CasAssessment::class, 'learning_outcome_id');
    }
}
