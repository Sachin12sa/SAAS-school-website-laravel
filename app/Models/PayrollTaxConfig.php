<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Does NOT use HasTenantScope — tenant_id is nullable (null = global default).
// Queries must explicitly filter by tenant_id or NULL to get the right slabs.
class PayrollTaxConfig extends Model
{
    protected $fillable = [
        'tenant_id', 'fiscal_year', 'gender', 'marital_status',
        'slab_min', 'slab_max', 'rate', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'slab_min'  => 'float',
            'slab_max'  => 'float',
            'rate'      => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForFiscalYear($query, string $year)
    {
        return $query->where('fiscal_year', $year);
    }
}
