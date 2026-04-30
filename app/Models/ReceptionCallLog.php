<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionCallLog extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'call_type',
        'calling_purpose_id',
        'name',
        'mobile_no',
        'call_date',
        'start_time',
        'end_time',
        'follow_up_date',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'call_date' => 'date',
            'follow_up_date' => 'date',
        ];
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(ReceptionReference::class, 'calling_purpose_id');
    }
}
