<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TeacherWorkloadAdjustment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'teacher_id',
        'type',
        'work_date',
        'periods',
        'amount',
        'source_type',
        'source_id',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'periods' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
