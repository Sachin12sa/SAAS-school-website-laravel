<?php

namespace App\Models\Cas;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Project / practical / creative work record (guideline p.7-8 formats),
 * doubling as the student's portfolio (कार्यसञ्चयिका) entry with optional
 * evidence upload.
 */
class CasWorkLog extends Model
{
    use HasTenantScope;

    protected $table = 'cas_work_logs';

    public const TYPES = [
        'project'   => 'Project work (परियोजना कार्य)',
        'practical' => 'Practical work (प्रयोगात्मक कार्य)',
        'creative'  => 'Creative work (सिर्जनात्मक कार्य)',
        'portfolio' => 'Portfolio item (कार्यसञ्चयिका)',
    ];

    protected $fillable = [
        'tenant_id', 'academic_session_id', 'student_id', 'curriculum_unit_id',
        'type', 'title', 'description', 'covered_outcomes', 'rating',
        'suggestion', 'file_path', 'created_by',
    ];

    protected $casts = ['rating' => 'integer'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Absolute URL for the uploaded evidence (mobile-safe — url(), not asset()). */
    public function fileUrl(): ?string
    {
        return $this->file_path ? url('storage/' . ltrim($this->file_path, '/')) : null;
    }
}
