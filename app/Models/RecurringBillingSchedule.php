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
        'skip_months',
        'skip_suspended_students',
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
            'amount'                  => 'decimal:2',
            'start_date'              => 'date',
            'end_date'                => 'date',
            'next_run_date'           => 'date',
            'metadata'                => 'array',
            'skip_months'             => 'array',   // [4, 5] = skip April and May
            'skip_suspended_students' => 'boolean',
        ];
    }

    /**
     * Should this schedule run in the given Carbon month?
     * Returns false if the month number is in skip_months.
     */
    public function shouldRunInMonth(\Carbon\Carbon $period): bool
    {
        $skipMonths = $this->skip_months ?? [];
        return ! in_array((int) $period->month, $skipMonths);
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'billable_id');
    }

    public function runs()
    {
        return $this->hasMany(RecurringBillingRun::class);
    }

    public function getModuleLabelAttribute(): string
    {
        return match ($this->module) {
            'hostel'      => '🏠 Hostel',
            'transport'   => '🚌 Transport',
            'school_fee'  => '📚 School Fee',
            'coaching'    => '📖 Coaching',
            default       => ucfirst($this->module),
        };
    }
}
