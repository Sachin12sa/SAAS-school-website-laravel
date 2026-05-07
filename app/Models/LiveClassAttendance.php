<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class LiveClassAttendance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'live_class_id',
        'student_id',
        'participant_name',
        'participant_email',
        'participant_user_id',
        'joined_at',
        'left_at',
        'duration_seconds',
        'provider_payload',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'provider_payload' => 'array',
        ];
    }

    public function liveClass()
    {
        return $this->belongsTo(LiveClassModel::class, 'live_class_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
