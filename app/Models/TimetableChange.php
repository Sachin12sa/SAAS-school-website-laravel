<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TimetableChange extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'class_subject_timetable_id',
        'change_type',
        'starts_on',
        'ends_on',
        'old_value',
        'new_value',
        'status',
        'requested_by',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'old_value' => 'array',
            'new_value' => 'array',
        ];
    }

    public function classSlot()
    {
        return $this->belongsTo(ClassSubjectTimetableModel::class, 'class_subject_timetable_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
