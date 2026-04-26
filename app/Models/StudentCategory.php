<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StudentCategory extends Model
{
    use HasTenantScope;

    protected $table = 'student_categories';

    protected $fillable = ['tenant_id', 'name'];
}
