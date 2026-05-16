<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusMaintenance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'bus_id',
        'type',
        'date',
        'cost',
        'description',
        'next_due_date',
        'mileage',
        'done_by',
        'status',
        'created_by',
    ];

    protected $casts = [
        'date'          => 'date',
        'next_due_date' => 'date',
        'cost'          => 'float',
    ];

    public function bus()
    {
        return $this->belongsTo(Bus::class);
    }
}
