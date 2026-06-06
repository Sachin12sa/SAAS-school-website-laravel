<?php

namespace App\Models\Quiz;

use Illuminate\Database\Eloquent\Model;

class QuizAttemptAnswer extends Model
{
    protected $fillable = [
        'attempt_id', 'question_id', 'selected_answer_json', 'is_correct',
        'points_awarded', 'time_taken',
    ];

    protected $casts = [
        'selected_answer_json' => 'array',
        'is_correct' => 'boolean',
        'points_awarded' => 'decimal:2',
    ];
}
