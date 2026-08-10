<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's seat in one exam session — printed on the hall sheet. */
class ExamSeatAllocation extends Model
{
    use HasTenantScope;

    protected $table = 'exam_seat_allocations';

    protected $fillable = [
        'tenant_id', 'exam_session_id', 'student_id', 'exam_hall_id', 'seat_no',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
