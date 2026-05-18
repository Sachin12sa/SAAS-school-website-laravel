<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class PayrollAdjustment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'staff_id', 'staff_contract_id', 'type', 'source', 'title',
        'amount', 'minutes', 'period_start', 'period_end', 'status',
        'approval_status', 'staff_payslip_id', 'source_record_type', 'source_record_id',
        'created_by', 'approved_by', 'approved_at', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function employee()
    {
        return $this->staff();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending')->where('approval_status', 'pending');
    }

    public function scopeForPeriod($query, string $period)
    {
        [$year, $month] = explode('-', $period);
        $from = \Carbon\Carbon::createFromDate((int) $year, (int) $month, 1)->startOfMonth()->toDateString();
        $to = \Carbon\Carbon::createFromDate((int) $year, (int) $month, 1)->endOfMonth()->toDateString();

        return $query->where(function ($inside) use ($from, $to) {
            $inside->whereBetween('period_start', [$from, $to])
                ->orWhereBetween('period_end', [$from, $to])
                ->orWhere(function ($covering) use ($from, $to) {
                    $covering->where('period_start', '<=', $from)->where('period_end', '>=', $to);
                });
        });
    }

    public function getPayrollPeriodAttribute(): ?string
    {
        return $this->period_start?->format('Y-m');
    }
}
