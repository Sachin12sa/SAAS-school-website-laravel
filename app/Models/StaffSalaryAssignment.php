<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffSalaryAssignment extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'employee_id', 'staff_salary_template_id', 'effective_from', 'status'];

    protected function casts(): array
    {
        return ['effective_from' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function template()
    {
        return $this->belongsTo(StaffSalaryTemplate::class, 'staff_salary_template_id');
    }
}
