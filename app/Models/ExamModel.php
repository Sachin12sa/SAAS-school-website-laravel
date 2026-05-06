<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamModel extends Model
{
    use HasTenantScope;

    protected $table = 'exams';

    protected $fillable = [
        'tenant_id',
        'academic_session_id',
        'name',
        'exam_term_id',
        'exam_type',
        'mark_distribution',
        'note',
        'is_publish',
        'created_by',
        'is_delete',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function examTerm(): BelongsTo
    {
        return $this->belongsTo(ExamTerm::class, 'exam_term_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamScheduleModel::class, 'exam_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }

    /**
     * Paginated exam list for admin.
     * FIX: accepts $filters array instead of reading from Request directly.
     *
     * @param  array{name?: string, note?: string, date?: string, academic_session_id?: int} $filters
     */
    public static function getRecord(array $filters = [])
    {
        return self::select(
                'exams.*',
                'users.name      as created_name',
                'users.last_name as created_last_name',
                'exam_terms.name as term_name',
            )
            ->leftJoin('users',      'users.id',      '=', 'exams.created_by')
            ->leftJoin('exam_terms', 'exam_terms.id', '=', 'exams.exam_term_id')
            ->where('exams.is_delete', 0)
            ->when(! empty($filters['name']),
                fn ($q) => $q->where('exams.name', 'like', '%' . $filters['name'] . '%'))
            ->when(! empty($filters['note']),
                fn ($q) => $q->where('exams.note', 'like', '%' . $filters['note'] . '%'))
            ->when(! empty($filters['date']),
                fn ($q) => $q->whereDate('exams.created_at', $filters['date']))
            ->when(! empty($filters['academic_session_id']),
                fn ($q) => $q->where('exams.academic_session_id', $filters['academic_session_id']))
            ->orderByDesc('exams.id')
            ->paginate(10);
    }

    /**
     * All active exams — optionally scoped to an academic session.
     *
     * @param  int|null $academicSessionId  Null = all sessions (legacy).
     */
    public static function getExam(?int $academicSessionId = null)
    {
        return self::where('is_delete', 0)
            ->when($academicSessionId,
                fn ($q) => $q->where('academic_session_id', $academicSessionId))
            ->orderBy('id', 'asc')
            ->get();
    }
}
