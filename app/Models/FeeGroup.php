<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeGroup extends Model
{
    use HasTenantScope;

    protected $table = 'fee_groups';

    protected $fillable = [
        'tenant_id', 'name', 'description', 'status', 'is_delete', 'created_by',
    ];

    // ── Relationships ──────────────────────────────────────────────────────

    public function items()
    {
        return $this->hasMany(FeeGroupItem::class, 'fee_group_id');
    }

    public function itemsWithType()
    {
        return $this->hasMany(FeeGroupItem::class, 'fee_group_id')->with('feeType');
    }

    // ── Static helpers ─────────────────────────────────────────────────────

    public static function getRecord()
    {
        return self::with('itemsWithType')
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get();
    }

    public static function getActive()
    {
        return self::where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
    }

    public static function getSingle($id)
    {
        return self::with('itemsWithType')->findOrFail($id);
    }

    // ── Computed ───────────────────────────────────────────────────────────

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->itemsWithType->sum('amount');
    }
}
