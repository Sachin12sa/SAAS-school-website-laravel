<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class RecurringBillingSchedule extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'module',
        'title',
        'billable_type',
        'billable_id',
        'fee_type_id',
        'amount',
        'frequency',
        'start_date',
        'end_date',
        'due_day',
        'next_run_date',
        'status',
        'source_type',
        'source_id',
        'metadata',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'next_run_date' => 'date',
            'metadata' => 'array',
        ];
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function runs()
    {
        return $this->hasMany(RecurringBillingRun::class);
    }
}
