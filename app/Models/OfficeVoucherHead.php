<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class OfficeVoucherHead extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'type', 'status'];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function transactions()
    {
        return $this->hasMany(OfficeTransaction::class);
    }
}
