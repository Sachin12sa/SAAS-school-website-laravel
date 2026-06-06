<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class QuizLeaderboard extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'scope', 'scope_id', 'period_key', 'student_id', 'attempt_id',
        'score', 'accuracy', 'time_taken', 'rank', 'public_snapshot_json',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'accuracy' => 'decimal:2',
        'public_snapshot_json' => 'array',
    ];
}
