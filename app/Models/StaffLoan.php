<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffLoan extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'loan_amount', 'interest_rate',
        'total_amount', 'emi_amount', 'disbursed_date', 'purpose',
        'remaining_balance', 'total_paid', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['disbursed_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function repayments()
    {
        return $this->hasMany(StaffLoanRepayment::class)->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isFullyPaid(): bool
    {
        return $this->remaining_balance <= 0;
    }
}
