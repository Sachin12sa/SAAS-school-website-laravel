<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionPostalRecord extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'type',
        'reference_no',
        'sender_title',
        'receiver_title',
        'address',
        'note',
        'record_date',
        'document_path',
        'is_confidential',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'is_confidential' => 'boolean',
        ];
    }
}
