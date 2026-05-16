<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelFeeCollection extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'hostel_id',
        'hostel_allotment_id',
        'student_fee_id',
        'recurring_billing_schedule_id',
        'billing_month',
        'amount',
        'paid_amount',
        'status',
        'payment_date',
        'payment_method',
        'receipt_no',
        'collected_by',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'billing_month' => 'date',
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class, 'hostel_id');
    }

    public function allotment()
    {
        return $this->belongsTo(HostelAllotment::class, 'hostel_allotment_id');
    }

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }
}
