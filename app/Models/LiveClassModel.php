<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiveClassModel extends Model
{
    use HasTenantScope;
    use SoftDeletes;

    protected $table = 'live_classes';

    protected $fillable = [
        'tenant_id',
        'provider',
        'title',
        'class_id',
        'section_id',
        'teacher_id',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'timezone',
        'meeting_id',
        'meeting_password',
        'join_url',
        'start_url',
        'calendar_event_id',
        'provider_payload',
        'remarks',
        'status',
        'send_notification_sms',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'provider_payload' => 'array',
            'send_notification_sms' => 'boolean',
        ];
    }

    public function classModel()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances()
    {
        return $this->hasMany(LiveClassAttendance::class, 'live_class_id');
    }
}
