<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffLeaveApplication extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'staff_leave_category_id', 'start_date', 'end_date',
        'days', 'status', 'reason', 'comments', 'attachment', 'created_by',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function category()
    {
        return $this->belongsTo(StaffLeaveCategory::class, 'staff_leave_category_id');
    }
}
