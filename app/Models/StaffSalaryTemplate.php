<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffSalaryTemplate extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'basic_salary', 'overtime_rate',
        'total_allowances', 'total_deductions', 'net_salary', 'status',
    ];

    public function items()
    {
        return $this->hasMany(StaffSalaryTemplateItem::class)->orderBy('type')->orderBy('sort_order');
    }

    public function allowances()
    {
        return $this->hasMany(StaffSalaryTemplateItem::class)->where('type', 'allowance')->orderBy('sort_order');
    }

    public function deductions()
    {
        return $this->hasMany(StaffSalaryTemplateItem::class)->where('type', 'deduction')->orderBy('sort_order');
    }
}
