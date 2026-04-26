<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffAward extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'award_name', 'gift_item',
        'cash_price', 'award_reason', 'given_date', 'created_by',
    ];

    protected function casts(): array
    {
        return ['given_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }
}
