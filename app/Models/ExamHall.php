<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ExamHall extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'hall_no',
        'no_of_seats',
        'status',
        'created_by',
    ];
}
