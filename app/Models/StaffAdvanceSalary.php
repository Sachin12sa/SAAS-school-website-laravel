<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffAdvanceSalary extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'deduct_year', 'deduct_month',
        'amount', 'applied_on', 'status', 'reason', 'created_by',
    ];

    protected function casts(): array
    {
        return ['applied_on' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function getDeductPeriodAttribute(): string
    {
        return \Carbon\Carbon::createFromDate((int) $this->deduct_year, (int) $this->deduct_month, 1)->format('F Y');
    }
}
