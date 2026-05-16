<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffLoanRepayment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'staff_loan_id', 'employee_id', 'payroll_period',
        'deduction_amount', 'remaining_balance_after', 'staff_payslip_id',
    ];

    public function loan()
    {
        return $this->belongsTo(StaffLoan::class, 'staff_loan_id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function payslip()
    {
        return $this->belongsTo(StaffPayslip::class, 'staff_payslip_id');
    }
}
