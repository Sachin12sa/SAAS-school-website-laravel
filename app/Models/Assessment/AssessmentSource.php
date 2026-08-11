<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One assessment feeding a combined assessment.
 *
 * A source stays completely independent — it has its own results, its own
 * lifecycle, and correcting it triggers a recalculation of anything combining
 * it (V2 spec §15), rather than being absorbed and forgotten.
 */
class AssessmentSource extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_sources';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'source_assessment_id',
        'weight', 'is_base', 'sort_order',
    ];

    protected $attributes = [
        'is_base'    => false,
        'sort_order' => 0,
    ];

    protected $casts = [
        'weight'  => 'decimal:2',
        'is_base' => 'boolean',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function sourceAssessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'source_assessment_id');
    }
}
