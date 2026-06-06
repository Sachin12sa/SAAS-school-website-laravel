<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Smart Trigger rule definition.
 *
 * Admins create rules that are evaluated daily by EvaluateSmartTriggers.
 * When a condition is met for a student, a SmartTriggerDraft is created
 * for review in the AI Inbox.
 */
class SmartTrigger extends Model
{
    use HasTenantScope;

    protected $table = 'smart_triggers';

    protected $fillable = [
        'tenant_id', 'name', 'trigger_type', 'conditions',
        'message_channel', 'message_tone', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'is_active'  => 'boolean',
        ];
    }

    // ── Canonical trigger types ───────────────────────────────────────────────

    public const TYPES = [
        'absence_streak'  => [
            'label'       => 'Absence Streak',
            'description' => 'Trigger when a student is absent N consecutive days',
            'icon'        => 'bi-calendar-x-fill',
            'color'       => 'danger',
            'condition_field' => 'consecutive_days',
            'condition_label' => 'Consecutive absences',
            'condition_min'   => 1,
            'condition_max'   => 14,
            'condition_default'=> 3,
            'condition_unit'  => 'days',
        ],
        'fee_overdue' => [
            'label'       => 'Fee Overdue',
            'description' => 'Trigger when a fee is unpaid N days past the due date',
            'icon'        => 'bi-cash-coin',
            'color'       => 'warning',
            'condition_field' => 'days_overdue',
            'condition_label' => 'Days overdue',
            'condition_min'   => 1,
            'condition_max'   => 60,
            'condition_default'=> 7,
            'condition_unit'  => 'days',
        ],
        'attendance_low' => [
            'label'       => 'Low Attendance',
            'description' => 'Trigger when monthly attendance falls below N%',
            'icon'        => 'bi-graph-down-arrow',
            'color'       => 'info',
            'condition_field' => 'threshold_pct',
            'condition_label' => 'Attendance threshold',
            'condition_min'   => 50,
            'condition_max'   => 95,
            'condition_default'=> 75,
            'condition_unit'  => '%',
        ],
        // ── New trigger types (Audit C8) ─────────────────────────────────────
        'exam_below_threshold' => [
            'label'       => 'Exam Below Threshold',
            'description' => 'Trigger when a student scores below N% in an exam',
            'icon'        => 'bi-clipboard2-x-fill',
            'color'       => 'danger',
            'condition_field'  => 'threshold_pct',
            'condition_label'  => 'Passing threshold',
            'condition_min'    => 10,
            'condition_max'    => 80,
            'condition_default'=> 40,
            'condition_unit'   => '%',
        ],
        'birthday' => [
            'label'       => 'Birthday Wish',
            'description' => 'Send a birthday message on the student\'s birthday',
            'icon'        => 'bi-balloon-heart-fill',
            'color'       => 'success',
            'condition_field'  => null,   // no configurable condition — always fires on birthday
            'condition_label'  => null,
            'condition_unit'   => null,
        ],
        'library_overdue' => [
            'label'       => 'Library Book Overdue',
            'description' => 'Trigger when a student has not returned a library book after N days',
            'icon'        => 'bi-book-fill',
            'color'       => 'secondary',
            'condition_field'  => 'days_overdue',
            'condition_label'  => 'Days overdue',
            'condition_min'    => 1,
            'condition_max'    => 60,
            'condition_default'=> 7,
            'condition_unit'   => 'days',
        ],
    ];

    public const TONES = [
        'gentle' => 'Gentle',
        'formal' => 'Formal',
        'urgent' => 'Urgent',
    ];

    public const CHANNELS = [
        'sms'   => 'SMS only',
        'email' => 'Email only',
        'both'  => 'SMS + Email',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function drafts()
    {
        return $this->hasMany(SmartTriggerDraft::class, 'trigger_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function typeLabel(): string
    {
        return self::TYPES[$this->trigger_type]['label'] ?? $this->trigger_type;
    }

    public function typeColor(): string
    {
        return self::TYPES[$this->trigger_type]['color'] ?? 'secondary';
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->trigger_type]['icon'] ?? 'bi-lightning-charge-fill';
    }

    /** The numeric condition value (e.g. 3 for "3 consecutive days"). */
    public function conditionValue(): int|float
    {
        $field = self::TYPES[$this->trigger_type]['condition_field'] ?? null;
        return $field ? (int) ($this->conditions[$field] ?? 0) : 0;
    }

    public function pendingDraftCount(): int
    {
        return $this->drafts()->where('status', 'pending')->count();
    }
}
