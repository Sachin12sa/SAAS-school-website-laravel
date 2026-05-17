<?php

namespace App\Models\HigherEd;

use App\Models\Subject;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HEAdhocLecture extends Model
{
    use HasTenantScope;

    protected $table = 'he_adhoc_lectures';

    protected $fillable = [
        'tenant_id', 'date', 'start_time', 'end_time',
        'subject_id', 'teacher_id', 'room_number',
        'lecture_type', 'reason', 'is_combined', 'combine_label', 'notes',
        'status', 'conducted_at', 'conducted_by',
        'payroll_processed', 'payroll_adjustment_id', 'created_by',
    ];

    protected $casts = [
        'date'             => 'date',
        'conducted_at'     => 'datetime',
        'is_combined'      => 'boolean',
        'payroll_processed'=> 'boolean',
    ];

    // ── Relationships ──────────────────────────────────────────────

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function sections()
    {
        return $this->belongsToMany(
            HESection::class,
            'he_adhoc_lecture_sections',
            'adhoc_lecture_id',
            'he_section_id'
        );
    }

    public function conductor()
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ────────────────────────────────────────────────────

    public function scopeScheduled($q) { return $q->where('status', 'scheduled'); }
    public function scopeConducted($q) { return $q->where('status', 'conducted'); }
    public function scopeForPeriod($q, $from, $to)
    {
        return $q->whereBetween('date', [$from, $to]);
    }

    // ── Helpers ───────────────────────────────────────────────────

    public function durationMinutes(): int
    {
        [$sh, $sm] = explode(':', substr($this->start_time, 0, 5));
        [$eh, $em] = explode(':', substr($this->end_time, 0, 5));
        return ($eh * 60 + $em) - ($sh * 60 + $sm);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'conducted' => 'success',
            'cancelled' => 'secondary',
            default     => 'warning',
        };
    }

    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'extra_class'          => 'Extra Class',
            'makeup_class'         => 'Make-up Class',
            'combined_sections'    => 'Combined Sections',
            'teacher_substitution' => 'Substitution',
            'special_event'        => 'Special Event',
            'lab_session'          => 'Lab Session',
            default                => 'Other',
        };
    }
}
