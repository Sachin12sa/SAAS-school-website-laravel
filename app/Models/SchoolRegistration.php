<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolRegistration extends Model
{
    protected $fillable = [
        'school_name',
        'subdomain',
        'admin_name',
        'admin_email',
        'admin_phone',
        'address',
        'school_type',
        'student_count_range',
        'plan_slug',
        'billing_cycle',
        'admin_password',
        'request_type',
        'status',
        'rejection_reason',
        'notes',
        'approved_by',
        'approved_at',
        'tenant_id',
        'welcome_email_status',
        'welcome_email_sent_at',
        'welcome_email_error',
        'welcome_sms_status',
        'welcome_sms_sent_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'welcome_email_sent_at' => 'datetime',
        'welcome_sms_sent_at' => 'datetime',
    ];

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeRegistrations($query)
    {
        return $query->where('request_type', 'registration');
    }

    public function scopeDemos($query)
    {
        return $query->where('request_type', 'demo');
    }
}
