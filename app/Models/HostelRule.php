<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelRule extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'hostel_id', 'title', 'rule_description', 'penalty_amount', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'penalty_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }
}
