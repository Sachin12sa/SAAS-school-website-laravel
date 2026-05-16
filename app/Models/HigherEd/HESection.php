<?php

namespace App\Models\HigherEd;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HESection extends Model
{
    use HasTenantScope;

    protected $table    = 'he_sections';
    protected $fillable = [
        'tenant_id', 'program_id', 'program_level_id', 'batch_id',
        'name', 'capacity', 'description', 'is_delete',
    ];

    // ── Relationships ─────────────────────────────────────────────

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function programLevel()
    {
        return $this->belongsTo(ProgramLevel::class, 'program_level_id');
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function enrollments()
    {
        return $this->hasMany(\App\Models\HigherEd\ProgramEnrollment::class, 'he_section_id');
    }

    // ── Scopes ────────────────────────────────────────────────────

    public function scopeActive($q)
    {
        return $q->where('is_delete', 0);
    }

    public function scopeForLevel($q, $programId, $levelId, $batchId)
    {
        return $q->where('program_id', $programId)
                 ->where('program_level_id', $levelId)
                 ->where('batch_id', $batchId);
    }

    // ── Helpers ───────────────────────────────────────────────────

    public function getStudentCountAttribute(): int
    {
        return \App\Models\HigherEd\ProgramEnrollment::where('he_section_id', $this->id)
            ->where('status', 'active')
            ->count();
    }
}
