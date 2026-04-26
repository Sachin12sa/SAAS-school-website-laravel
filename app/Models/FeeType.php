<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasTenantScope;

    protected $table = 'fee_types';

    protected $fillable = [
        'tenant_id', 'name', 'amount', 'frequency',
        'description', 'status', 'is_delete', 'created_by',
    ];

    // ── Relationships ──────────────────────────────────────────────────────

    public function fees()
    {
        return $this->hasMany(StudentFee::class, 'fee_type_id');
    }

    public function groupItems()
    {
        return $this->hasMany(FeeGroupItem::class, 'fee_type_id');
    }

    // ── Static helpers (tenant-scoped via HasTenantScope global scope) ─────

    public static function getRecord()
    {
        return self::where('is_delete', 0)->orderBy('name')->get();
    }

    public static function getActive()
    {
        return self::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
    }

    public static function getSingle($id)
    {
        return self::findOrFail($id);
    }

    // ── Accessors ──────────────────────────────────────────────────────────

    public function getFrequencyLabelAttribute(): string
    {
        return match ($this->frequency) {
            'monthly'   => 'Monthly',
            'quarterly' => 'Quarterly',
            'yearly'    => 'Yearly',
            'one_time'  => 'One Time',
            default     => ucfirst($this->frequency),
        };
    }
}
