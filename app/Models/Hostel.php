<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Hostel extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'type', 'warden_name', 'warden_phone', 'address', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rooms()
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function allotments()
    {
        return $this->hasMany(HostelAllotment::class);
    }

    public function activeAllotments()
    {
        return $this->hasMany(HostelAllotment::class)->where('status', 'Active');
    }

    public function rules()
    {
        return $this->hasMany(HostelRule::class);
    }
}
