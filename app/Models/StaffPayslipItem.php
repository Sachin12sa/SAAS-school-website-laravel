<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffPayslipItem extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'staff_payslip_id', 'type', 'title', 'amount', 'sort_order',
    ];

    public function payslip()
    {
        return $this->belongsTo(StaffPayslip::class, 'staff_payslip_id');
    }
}
