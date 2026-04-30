<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionAdmissionEnquiry extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'gender',
        'date_of_birth',
        'previous_school',
        'father_name',
        'mother_name',
        'mobile_no',
        'email',
        'address',
        'no_of_child',
        'assigned_to',
        'reference_id',
        'response_id',
        'response',
        'note',
        'enquiry_date',
        'class_id',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'enquiry_date' => 'date',
        ];
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function applyingClass(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(ReceptionReference::class, 'reference_id');
    }

    public function responseType(): BelongsTo
    {
        return $this->belongsTo(ReceptionReference::class, 'response_id');
    }
}
