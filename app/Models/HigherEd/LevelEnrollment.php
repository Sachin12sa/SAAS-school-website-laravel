<?php

namespace App\Models\HigherEd;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class LevelEnrollment extends Model
{
    use HasTenantScope;

    protected $table = 'level_enrollments';

    protected $fillable = [
        'tenant_id', 'program_enrollment_id', 'program_level_id', 'academic_session_id',
        'symbol_number',
        'status', 'gpa', 'cgpa', 'percentage', 'result_date', 'remarks', 'created_by',
    ];

    protected $casts = [
        'result_date' => 'date',
        'gpa'         => 'float',
        'cgpa'        => 'float',
        'percentage'  => 'float',
    ];

    public function programEnrollment()
    {
        return $this->belongsTo(ProgramEnrollment::class, 'program_enrollment_id');
    }

    public function level()
    {
        return $this->belongsTo(ProgramLevel::class, 'program_level_id');
    }

    public function subjectEnrollments()
    {
        return $this->hasMany(SubjectEnrollment::class, 'level_enrollment_id');
    }

    public function scopeEnrolled($query)
    {
        return $query->where('status', 'enrolled');
    }

    public function scopeBack($query)
    {
        return $query->where('status', 'back');
    }
}
