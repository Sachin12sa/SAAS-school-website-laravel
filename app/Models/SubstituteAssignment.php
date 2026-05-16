<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class SubstituteAssignment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'class_subject_timetable_id',
        'absent_teacher_id',
        'substitute_teacher_id',
        'assignment_date',
        'status',
        'pay_amount',
        'remarks',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'assignment_date' => 'date',
            'pay_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function classSlot()
    {
        return $this->belongsTo(ClassSubjectTimetableModel::class, 'class_subject_timetable_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
    }

    public function absentTeacher()
    {
        return $this->belongsTo(User::class, 'absent_teacher_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
