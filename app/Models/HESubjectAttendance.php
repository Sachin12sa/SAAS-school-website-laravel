<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HESubjectAttendance extends Model
{
    use HasTenantScope;

    protected $table = 'he_subject_attendances';

    protected $fillable = [
        'tenant_id',
        'student_id',
        'subject_id',
        'program_id',
        'batch_id',
        'level_id',
        'attendance_date',
        'attendance_type',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'attendance_type' => 'integer',
        ];
    }

    // ── Reuse the same TYPES constant for consistency ──────────────────────
    public const TYPES = StudentAttendanceModel::TYPES;

    public static function typeMeta(?int $type): array
    {
        return self::TYPES[(int) $type] ?? [
            'label' => 'Unknown',
            'color' => 'secondary',
            'icon'  => 'bi-question-circle',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * Attendance rate % for a student in a subject (0–100).
     * Uses only Present (1) and Late (3) as "attended".
     */
    public static function attendanceRate(int $studentId, int $subjectId, ?string $from = null, ?string $to = null): float
    {
        $q = self::where('student_id', $studentId)->where('subject_id', $subjectId);
        if ($from) $q->where('attendance_date', '>=', $from);
        if ($to)   $q->where('attendance_date', '<=', $to);

        $total = (clone $q)->count();
        if ($total === 0) return 0.0;

        $attended = (clone $q)->whereIn('attendance_type', [1, 3])->count();
        return round(($attended / $total) * 100, 1);
    }

    /**
     * Per-subject summary for a student: ['subject_id' => ['total' => n, 'attended' => n, 'rate' => %]]
     */
    public static function studentSubjectSummary(int $studentId, ?int $programId = null, ?string $from = null, ?string $to = null): array
    {
        $q = self::selectRaw('subject_id, COUNT(*) as total, SUM(attendance_type IN (1,3)) as attended')
            ->where('student_id', $studentId)
            ->when($programId, fn ($q) => $q->where('program_id', $programId))
            ->when($from,      fn ($q) => $q->where('attendance_date', '>=', $from))
            ->when($to,        fn ($q) => $q->where('attendance_date', '<=', $to))
            ->groupBy('subject_id')
            ->get();

        $result = [];
        foreach ($q as $row) {
            $total    = (int) $row->total;
            $attended = (int) $row->attended;
            $result[$row->subject_id] = [
                'total'    => $total,
                'attended' => $attended,
                'rate'     => $total > 0 ? round(($attended / $total) * 100, 1) : 0.0,
            ];
        }
        return $result;
    }
}
