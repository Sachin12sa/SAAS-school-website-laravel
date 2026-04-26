<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffSalaryTemplateItem extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'staff_salary_template_id', 'type', 'title', 'amount', 'sort_order'];
}
