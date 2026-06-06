<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuizAttempt extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'uuid', 'tenant_id', 'student_id', 'school_id', 'quiz_mode', 'template_id',
        'master_set_id', 'class_id', 'subject_id', 'question_count', 'score', 'max_score',
        'accuracy', 'time_taken', 'xp_earned', 'rank', 'started_at', 'ended_at',
        'expires_at', 'is_completed', 'is_flagged', 'flags_json', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_completed' => 'boolean',
        'is_flagged' => 'boolean',
        'flags_json' => 'array',
        'score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'accuracy' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attempt) {
            $attempt->uuid ??= (string) Str::uuid();
        });
    }

    public function questions()
    {
        return $this->hasMany(QuizAttemptQuestion::class, 'attempt_id')->orderBy('position');
    }

    public function answers()
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }

    public function events()
    {
        return $this->hasMany(QuizEvent::class, 'attempt_id')->latest('id');
    }

    public function masterSet()
    {
        return $this->belongsTo(QuizMasterSet::class, 'master_set_id');
    }
}
