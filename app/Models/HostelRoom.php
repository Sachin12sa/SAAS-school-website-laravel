<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelRoom extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'hostel_id', 'room_no', 'capacity', 'monthly_fee', 'has_ac', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'monthly_fee' => 'decimal:2',
            'has_ac' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }

    public function allotments()
    {
        return $this->hasMany(HostelAllotment::class);
    }

    public function activeAllotments()
    {
        return $this->hasMany(HostelAllotment::class)->where('status', 'Active');
    }
}
