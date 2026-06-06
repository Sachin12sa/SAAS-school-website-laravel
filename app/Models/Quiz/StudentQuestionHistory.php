<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StudentQuestionHistory extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'question_id', 'attempt_id', 'is_correct', 'attempted_at',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'attempted_at' => 'datetime',
    ];
}
