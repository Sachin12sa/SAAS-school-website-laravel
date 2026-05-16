<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class RecurringBillingRun extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'recurring_billing_schedule_id',
        'billing_period',
        'due_date',
        'student_fee_id',
        'staff_payslip_id',
        'status',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'billing_period' => 'date',
            'due_date' => 'date',
        ];
    }

    public function schedule()
    {
        return $this->belongsTo(RecurringBillingSchedule::class, 'recurring_billing_schedule_id');
    }

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class);
    }
}
