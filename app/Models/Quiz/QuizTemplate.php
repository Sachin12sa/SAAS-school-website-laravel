<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class QuizTemplate extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'mode', 'question_count', 'difficulty_rules_json',
        'time_limit_seconds', 'time_per_question', 'attempt_limit', 'attempt_window',
        'leaderboard_scope', 'leaderboard_enabled', 'anti_cheat_enabled', 'rules_json',
        'is_active',
    ];

    protected $casts = [
        'difficulty_rules_json' => 'array',
        'rules_json' => 'array',
        'leaderboard_enabled' => 'boolean',
        'anti_cheat_enabled' => 'boolean',
        'is_active' => 'boolean',
    ];
}
