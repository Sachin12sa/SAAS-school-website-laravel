<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StudentHealthRecord extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'academic_session_id', 'blood_group',
        'height', 'weight', 'bmi', 'vision_left', 'vision_right',
        'hearing_left', 'hearing_right', 'dental_status',
        'allergies', 'chronic_conditions', 'physical_disability',
        'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation',
        'notes', 'examined_by', 'examined_date', 'created_by',
    ];

    protected function casts(): array
    {
        return ['examined_date' => 'date'];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function examiner()
    {
        return $this->belongsTo(User::class, 'examined_by');
    }

    public function getBmiStatusAttribute(): string
    {
        if (! $this->bmi) {
            return 'Unknown';
        }
        return match (true) {
            $this->bmi < 18.5 => 'Underweight',
            $this->bmi < 25.0 => 'Normal',
            $this->bmi < 30.0 => 'Overweight',
            default            => 'Obese',
        };
    }
}
