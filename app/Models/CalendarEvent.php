<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CalendarEvent extends Model
{
    use HasTenantScope, SoftDeletes;

    public const CATEGORIES = [
        'academic' => ['label' => 'Academic', 'color' => '#0d9488', 'icon' => 'bi-mortarboard'],
        'holiday' => ['label' => 'Holiday', 'color' => '#22c55e', 'icon' => 'bi-sun'],
        'exam' => ['label' => 'Exam', 'color' => '#7c3aed', 'icon' => 'bi-clipboard2-check'],
        'fee' => ['label' => 'Fee', 'color' => '#f59e0b', 'icon' => 'bi-cash-coin'],
        'payroll' => ['label' => 'Payroll', 'color' => '#06b6d4', 'icon' => 'bi-receipt'],
        'notice' => ['label' => 'Notice', 'color' => '#ef4444', 'icon' => 'bi-megaphone'],
        'meeting' => ['label' => 'Meeting', 'color' => '#2563eb', 'icon' => 'bi-people'],
        'health' => ['label' => 'Health', 'color' => '#14b8a6', 'icon' => 'bi-heart-pulse'],
        'custom' => ['label' => 'Custom', 'color' => '#64748b', 'icon' => 'bi-calendar-event'],
    ];

    public const AUDIENCES = [
        'all' => 'Everyone',
        'role' => 'Role Specific',
        'class' => 'Class',
        'section' => 'Section',
        'staff' => 'Staff Only',
        'students' => 'Students Only',
        'parents' => 'Parents Only',
    ];

    protected $fillable = [
        'tenant_id',
        'title',
        'description',
        'category',
        'workspace',
        'color',
        'attachment_path',
        'start_date',
        'end_date',
        'start_bs_date',
        'end_bs_date',
        'is_all_day',
        'is_holiday',
        'is_recurring',
        'is_system_generated',
        'recurrence_rule',
        'audience',
        'target_role',
        'class_id',
        'section_id',
        'created_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'is_all_day' => 'boolean',
            'is_holiday' => 'boolean',
            'is_recurring' => 'boolean',
            'is_system_generated' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? ucfirst((string) $this->category);
    }

    public function categoryIcon(): string
    {
        return self::CATEGORIES[$this->category]['icon'] ?? 'bi-calendar-event';
    }
}
