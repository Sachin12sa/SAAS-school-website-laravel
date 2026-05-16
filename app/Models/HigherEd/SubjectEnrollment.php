<?php

namespace App\Models\HigherEd;

use App\Models\Subject;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class SubjectEnrollment extends Model
{
    use HasTenantScope;

    protected $table = 'subject_enrollments';

    protected $fillable = [
        'tenant_id', 'level_enrollment_id', 'subject_id',
        'enrollment_type', 'status', 'grade_point', 'obtained_marks', 'grade', 'created_by',
    ];

    protected $casts = [
        'grade_point'    => 'float',
        'obtained_marks' => 'float',
    ];

    public function levelEnrollment()
    {
        return $this->belongsTo(LevelEnrollment::class, 'level_enrollment_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function scopeBack($query)
    {
        return $query->where('enrollment_type', 'back');
    }
}
