<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Homework Submit Model
 *
 * PATTERN FIX: Removed all Request::get() calls from static model methods.
 * All filter parameters are now accepted explicitly so controllers remain
 * the only HTTP-aware layer.
 *
 * TENANT FIX (2026-05-20): tenant_id column added via migration
 * 2026_05_20_100000_add_tenant_id_to_homework_submits.php.
 * HasTenantScope now applied — all queries directly tenant-scoped.
 */
class HomeworkSubmitModel extends Model
{
    use HasTenantScope;

    protected $table = 'homework_submits';

    protected $fillable = [
        'tenant_id',
        'homework_id',
        'student_id',
        'description',
        'document_file',
        'marks',
        'feedback',
        'status',
        'evaluated_by',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'evaluated_at' => 'datetime',
            'marks'        => 'float',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function homework(): BelongsTo
    {
        return $this->belongsTo(HomeworkModel::class, 'homework_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Submissions for one homework assignment — used by admin to review submissions.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{student_name?: string, submission_date?: string} $filters
     */
    public static function getRecord(int $homework_id, array $filters = [], int $perPage = 10)
    {
        $query = self::select(
            'homework_submits.*',
            'users.name      as student_name',
            'users.last_name as student_last_name',
        )
        ->join('users', 'users.id', '=', 'homework_submits.student_id')
        ->where('homework_submits.homework_id', $homework_id);

        if (! empty($filters['student_name'])) {
            $query->where('users.name', 'like', '%' . $filters['student_name'] . '%');
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homework_submits.created_at', $filters['submission_date']);
        }

        return $query->orderByDesc('homework_submits.id')->paginate($perPage);
    }

    /**
     * Submissions across a teacher's classes.
     *
     * FIX: teacher_id taken from Auth here (acceptable since it's a read-only
     * filter, not business logic). $filters passed explicitly.
     *
     * @param  int[]  $class_ids
     * @param  array{student_name?: string, submission_date?: string} $filters
     */
    public static function getRecordTeacher(array $class_ids, array $filters = [], int $perPage = 10)
    {
        $teacher_id = Auth::id();

        $query = self::select(
            'homework_submits.*',
            'users.name      as student_name',
            'users.last_name as student_last_name',
        )
        ->join('users',                'users.id',                          '=', 'homework_submits.student_id')
        ->join('homeworks',            'homeworks.id',                      '=', 'homework_submits.homework_id')
        ->join('assign_class_teachers','assign_class_teachers.class_id',    '=', 'homeworks.class_id')
        ->where('assign_class_teachers.teacher_id', $teacher_id)
        ->whereIn('homeworks.class_id', $class_ids);

        if (! empty($filters['student_name'])) {
            $query->where('users.name', 'like', '%' . $filters['student_name'] . '%');
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homework_submits.created_at', $filters['submission_date']);
        }

        return $query->orderByDesc('homework_submits.id')->paginate($perPage);
    }

    /**
     * A student's own submitted homeworks.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{subject_name?: string, from_homework_date?: string, from_submission_date?: string} $filters
     */
    public static function getRecordStudent(int $student_id, array $filters = [], int $perPage = 10)
    {
        $query = self::select(
            'homework_submits.*',
            'classes.name       as class_name',
            'subjects.name      as subject_name',
            'users.name         as created_by_name',
            'users.last_name    as created_by_last_name',
        )
        ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
        ->join('users',     'users.id',     '=', 'homeworks.created_by')
        ->join('classes',   'classes.id',   '=', 'homeworks.class_id')
        ->join('subjects',  'subjects.id',  '=', 'homeworks.subject_id')
        ->where('homework_submits.student_id', $student_id)
        ->where('homeworks.is_delete', 0);

        if (! empty($filters['subject_name'])) {
            $query->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
        }
        if (! empty($filters['from_homework_date'])) {
            $query->where('homeworks.homework_date', '>=', $filters['from_homework_date']);
        }
        if (! empty($filters['from_submission_date'])) {
            $query->where('homeworks.submission_date', '>=', $filters['from_submission_date']);
        }

        return $query->orderByDesc('homework_submits.id')->paginate($perPage);
    }

    /**
     * Homework submission report — admin overview.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{student_name?: string, class_id?: int, subject_name?: string, from_homework_date?: string, from_submission_date?: string} $filters
     */
    public static function getHomeworkReport(array $filters = [], int $perPage = 10)
    {
        $query = self::select(
            'homework_submits.*',
            'classes.name       as class_name',
            'subjects.name      as subject_name',
            'users.name         as first_name',
            'users.last_name    as last_name',
        )
        ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
        ->join('users',     'users.id',     '=', 'homework_submits.student_id')
        ->join('classes',   'classes.id',   '=', 'homeworks.class_id')
        ->join('subjects',  'subjects.id',  '=', 'homeworks.subject_id');

        if (! empty($filters['student_name'])) {
            $search = $filters['student_name'];
            $query->where(function ($q) use ($search) {
                $q->where('users.name',      'like', '%' . $search . '%')
                  ->orWhere('users.last_name','like', '%' . $search . '%');
            });
        }
        if (! empty($filters['class_id'])) {
            $query->where('homeworks.class_id', $filters['class_id']);
        }
        if (! empty($filters['subject_name'])) {
            $query->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
        }
        if (! empty($filters['from_homework_date'])) {
            $query->where('homeworks.homework_date', '>=', $filters['from_homework_date']);
        }
        if (! empty($filters['from_submission_date'])) {
            $query->where('homeworks.submission_date', '>=', $filters['from_submission_date']);
        }

        return $query->orderByDesc('homework_submits.id')->paginate($perPage);
    }

    /**
     * Homework submission report for a teacher's classes.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  int[]  $class_ids
     * @param  array{created_by_name?: string, submission_date?: string} $filters
     */
    public static function getHomeworkReportTeacher(array $class_ids, array $filters = [], int $perPage = 20)
    {
        $query = self::select(
            'homework_submits.*',
            'classes.name       as class_name',
            'subjects.name      as subject_name',
            'users.name         as created_by_name',
            'users.last_name    as created_by_last_name',
        )
        ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
        ->join('users',     'users.id',     '=', 'homework_submits.student_id')
        ->join('classes',   'classes.id',   '=', 'homeworks.class_id')
        ->join('subjects',  'subjects.id',  '=', 'homeworks.subject_id')
        ->whereIn('homeworks.class_id', $class_ids)
        ->where('homeworks.is_delete', 0);

        if (! empty($filters['created_by_name'])) {
            $query->where('users.name', 'like', '%' . $filters['created_by_name'] . '%');
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homeworks.submission_date', $filters['submission_date']);
        }

        return $query->orderByDesc('homeworks.id')->paginate($perPage);
    }
}
