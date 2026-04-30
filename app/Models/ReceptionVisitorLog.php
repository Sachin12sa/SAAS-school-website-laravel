<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionVisitorLog extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'visiting_purpose_id',
        'name',
        'mobile_no',
        'visit_date',
        'entry_time',
        'exit_time',
        'number_of_visitors',
        'id_number',
        'token_pass',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(ReceptionReference::class, 'visiting_purpose_id');
    }
}
