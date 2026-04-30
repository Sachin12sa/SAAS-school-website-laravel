<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamTerm extends Model
{
    protected $fillable = ['name', 'sort_order', 'status', 'created_by'];
}
