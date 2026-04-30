<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamMarkDistribution extends Model
{
    protected $fillable = [
        'name',
        'full_marks',
        'pass_marks',
        'component',
        'sort_order',
        'status',
        'created_by',
    ];
}
