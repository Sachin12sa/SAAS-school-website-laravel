<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class QuizEvent extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'attempt_id', 'student_id', 'event_type', 'payload_json',
        'ip_address', 'user_agent',
    ];

    protected $casts = [
        'payload_json' => 'array',
    ];
}
