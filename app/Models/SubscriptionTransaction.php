<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SubscriptionTransaction extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'reference_no', 'tenant_id', 'plan_id', 'amount',
        'status', 'payment_status', 'payment_method', 'notes',
        'approved_at', 'approved_by',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    // Auto-generate reference number on create
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->reference_no)) {
                $model->reference_no = strtoupper(Str::random(6)) . rand(100, 999);
            }
        });
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'approved' => ['bg' => 'rgba(0,212,160,.12)',   'color' => '#00d4a0'],
            'rejected' => ['bg' => 'rgba(255,77,77,.12)',   'color' => '#ff4d4d'],
            default    => ['bg' => 'rgba(245,166,35,.12)',  'color' => '#f5a623'],
        };
    }

    public function paymentBadge(): array
    {
        return match ($this->payment_status) {
            'paid'    => ['label' => 'Paid',             'bg' => 'rgba(0,212,160,.12)',   'color' => '#00d4a0'],
            'offline' => ['label' => 'Offline Payments', 'bg' => 'rgba(245,166,35,.12)',  'color' => '#f5a623'],
            default   => ['label' => 'Unpaid',           'bg' => 'rgba(255,77,77,.12)',   'color' => '#ff4d4d'],
        };
    }
}