<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ExamTerm extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'sort_order', 'status', 'created_by'];
}
