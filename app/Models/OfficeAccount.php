<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class OfficeAccount extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'account_name', 'account_number', 'description', 'opening_balance',
        'current_balance', 'qr_code', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function transactions()
    {
        return $this->hasMany(OfficeTransaction::class);
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return $this->qr_code ? Storage::disk('public')->url($this->qr_code) : null;
    }
}
