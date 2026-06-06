<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CoachingFeeSetting extends Model
{
    use HasTenantScope;

    protected $table    = 'coaching_fee_settings';
    protected $fillable = ['tenant_id', 'coaching_type', 'monthly_amount', 'billing_day', 'is_active', 'notes'];
    protected $casts    = ['monthly_amount' => 'float', 'is_active' => 'boolean'];
}
