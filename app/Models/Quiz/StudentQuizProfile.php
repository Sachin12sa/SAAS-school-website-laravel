<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StudentQuizProfile extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'subject_id', 'skill_rating',
        'practice_streak', 'last_practice_at', 'weak_topics_json',
    ];

    protected $casts = [
        'last_practice_at' => 'datetime',
        'weak_topics_json' => 'array',
    ];
}
