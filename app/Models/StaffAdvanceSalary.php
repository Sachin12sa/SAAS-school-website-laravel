<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffAdvanceSalary extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'deduct_year', 'deduct_month',
        'amount', 'applied_on', 'status', 'paid_at', 'office_account_id', 'reason', 'created_by',
    ];

    protected function casts(): array
    {
        return ['applied_on' => 'date', 'paid_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function officeAccount()
    {
        return $this->belongsTo(OfficeAccount::class);
    }

    public function financeApproval()
    {
        return $this->morphOne(FinanceApprovalRequest::class, 'source');
    }

    public function getDeductPeriodAttribute(): string
    {
        return \Carbon\Carbon::createFromDate((int) $this->deduct_year, (int) $this->deduct_month, 1)->format('F Y');
    }
}
