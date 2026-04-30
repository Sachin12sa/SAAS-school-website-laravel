<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionComplaint extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'complaint_type_id',
        'complainant_name',
        'mobile_no',
        'complaint_date',
        'solution_date',
        'status',
        'assigned_to',
        'description',
        'solution',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'complaint_date' => 'date',
            'solution_date' => 'date',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ReceptionReference::class, 'complaint_type_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
