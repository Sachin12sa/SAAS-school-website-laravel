<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * AI-drafted message waiting in the Smart Triggers Inbox.
 *
 * Created by SmartTriggerService when a trigger condition fires.
 * Admins review, optionally edit, then Send or Dismiss.
 */
class SmartTriggerDraft extends Model
{
    use HasTenantScope;

    protected $table = 'smart_trigger_drafts';

    protected $fillable = [
        'tenant_id', 'trigger_id', 'student_id', 'parent_id',
        'recipient_name', 'recipient_phone',
        'drafted_message', 'channel', 'status',
        'trigger_data', 'sent_at', 'dismissed_at',
    ];

    protected function casts(): array
    {
        return [
            'trigger_data' => 'array',
            'sent_at'      => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function trigger()
    {
        return $this->belongsTo(SmartTrigger::class, 'trigger_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function scopeSent($q)
    {
        return $q->where('status', 'sent');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending'   => 'bg-warning text-dark',
            'sent'      => 'bg-success',
            'dismissed' => 'bg-secondary',
            'failed'    => 'bg-danger',
            default     => 'bg-light text-dark',
        };
    }
}
