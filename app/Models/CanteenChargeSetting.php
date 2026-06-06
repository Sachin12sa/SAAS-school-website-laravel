<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CanteenChargeSetting extends Model
{
    use HasTenantScope;

    protected $table    = 'canteen_charge_settings';
    protected $fillable = [
        'tenant_id', 'class_id', 'amount', 'label',
        'billing_day', 'is_active', 'notes', 'created_by',
    ];
    protected $casts = [
        'amount'     => 'float',
        'billing_day'=> 'integer',
        'is_active'  => 'boolean',
    ];

    public function myClass() { return $this->belongsTo(ClassModel::class, 'class_id'); }

    /**
     * Get the applicable charge for a given class.
     * Class-specific rate wins over global rate.
     */
    public static function getRateForClass(?int $classId): ?self
    {
        if ($classId) {
            $specific = static::where('class_id', $classId)->where('is_active', true)->first();
            if ($specific) return $specific;
        }
        // Fall back to global rate (null class_id)
        return static::whereNull('class_id')->where('is_active', true)->first();
    }
}
