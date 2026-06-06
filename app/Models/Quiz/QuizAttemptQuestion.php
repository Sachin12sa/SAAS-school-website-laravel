<?php

namespace App\Models\Quiz;

use Illuminate\Database\Eloquent\Model;

class QuizAttemptQuestion extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'position', 'options_json', 'option_order_json'];

    protected $casts = [
        'options_json' => 'array',
        'option_order_json' => 'array',
    ];

    public function question()
    {
        return $this->belongsTo(QuizQuestion::class, 'question_id')->withoutGlobalScope('tenant');
    }
}
