<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TransportFeeCollection extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'bus_id',
        'bus_route_id',
        'bus_allotment_id',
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

    public function bus()
    {
        return $this->belongsTo(Bus::class, 'bus_id');
    }

    public function route()
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function allotment()
    {
        return $this->belongsTo(BusAllotment::class, 'bus_allotment_id');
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
