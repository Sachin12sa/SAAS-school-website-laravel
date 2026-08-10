<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Exam-day attendance for one session — deliberately distinct from daily
 * attendance (V2 spec §16). Applying a session's absences records absent
 * entries through EntryService, never zeros.
 */
class ExamSessionAttendance extends Model
{
    use HasTenantScope;

    protected $table = 'exam_session_attendances';

    public const PRESENT = 'present';
    public const ABSENT  = 'absent';

    protected $fillable = [
        'tenant_id', 'exam_session_id', 'student_id', 'status', 'marked_by', 'marked_at',
    ];

    protected $casts = ['marked_at' => 'datetime'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
