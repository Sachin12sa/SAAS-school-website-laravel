<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ClinicVisit extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'person_id', 'person_type', 'visit_date', 'visit_time',
        'complaint', 'temperature', 'pulse', 'blood_pressure',
        'treatment_given', 'medicines_given', 'rest_given', 'referred', 'referred_to',
        'follow_up_date', 'follow_up_notes', 'status', 'examined_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date'    => 'date',
            'follow_up_date' => 'date',
            'rest_given'    => 'boolean',
            'referred'      => 'boolean',
        ];
    }

    public function person()
    {
        return $this->belongsTo(User::class, 'person_id');
    }

    public function examiner()
    {
        return $this->belongsTo(User::class, 'examined_by');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('visit_date', today());
    }

    public function scopeStudents($query)
    {
        return $query->where('person_type', 'student');
    }

    public function scopeStaff($query)
    {
        return $query->where('person_type', 'staff');
    }
}
