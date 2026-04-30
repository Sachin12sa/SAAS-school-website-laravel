<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamHall extends Model
{
    protected $fillable = [
        'hall_no',
        'no_of_seats',
        'status',
        'created_by',
    ];
}
