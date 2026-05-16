<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class VaccinationRecord extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'person_id', 'person_type', 'vaccine_name',
        'dose_number', 'dose_label', 'administered_date', 'administered_by',
        'batch_no', 'next_due_date', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'administered_date' => 'date',
            'next_due_date'     => 'date',
        ];
    }

    public function person()
    {
        return $this->belongsTo(User::class, 'person_id');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<', today());
    }

    public function scopeDueSoon($query, int $days = 30)
    {
        return $query->where('status', 'pending')
            ->whereNotNull('next_due_date')
            ->whereBetween('next_due_date', [today(), today()->addDays($days)]);
    }
}
