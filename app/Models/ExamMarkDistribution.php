<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ExamMarkDistribution extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'full_marks',
        'pass_marks',
        'component',
        'sort_order',
        'status',
        'created_by',
    ];
}
