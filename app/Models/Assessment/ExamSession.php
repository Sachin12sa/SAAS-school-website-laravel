<?php

namespace App\Models\Assessment;

use App\Models\ExamHall;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One sitting of one subject: date, time window, hall, invigilator.
 *
 * Created only through ScheduleService, which refuses student, room and
 * invigilator conflicts before the row exists.
 */
class ExamSession extends Model
{
    use HasTenantScope;

    protected $table = 'exam_sessions';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'assessment_subject_id',
        'session_date', 'starts_at', 'ends_at',
        'exam_hall_id', 'invigilator_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function assessmentSubject(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubject::class, 'assessment_subject_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(ExamHall::class, 'exam_hall_id');
    }

    public function invigilator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invigilator_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(ExamSeatAllocation::class, 'exam_session_id')->orderBy('seat_no');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ExamSessionAttendance::class, 'exam_session_id');
    }

    /** Two time windows overlap when each starts before the other ends. */
    public function overlaps(string $startsAt, string $endsAt): bool
    {
        return $this->starts_at < $endsAt && $startsAt < $this->ends_at;
    }
}
