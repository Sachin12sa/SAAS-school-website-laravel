<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Homework / Task Model
 *
 * SECURITY FIX: Added HasTenantScope — was missing, so `tenant_id` in
 * $fillable was never actually used to scope queries.
 *
 * BUG FIX: getHomework() relationship was BACKWARDS — belongsTo means
 * "this homework belongs to one submit", which is wrong.
 * Corrected to hasMany(HomeworkSubmitModel::class, 'homework_id').
 *
 * PATTERN FIX: Removed Request::get() calls from static model methods.
 * Controllers must pass search filters explicitly as an array.
 */
class HomeworkModel extends Model
{
    use HasTenantScope;

    protected $table = 'homeworks';

    protected $fillable = [
        'tenant_id',
        'task_type',
        'title',
        'class_id',
        'section_id',
        'he_program_id',
        'he_batch_id',
        'he_level_id',
        'subject_id',
        'homework_date',
        'submission_date',
        'max_marks',
        'weightage',
        'grading_mode',
        'description',
        'document_file',
        'created_by',
        'is_delete',
    ];

    protected function casts(): array
    {
        return [
            'homework_date'   => 'date',
            'submission_date' => 'date',
            'max_marks'       => 'integer',
            'weightage'       => 'float',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * All student submissions for this homework.
     *
     * FIX: Was belongsTo (wrong direction). Homework HAS MANY submits.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmitModel::class, 'homework_id');
    }

    // ══════════════════════════════════════════════════════════════════════
    // QUERY SCOPES
    // ══════════════════════════════════════════════════════════════════════

    public function scopeNotDeleted(Builder $q): Builder
    {
        return $q->where('homeworks.is_delete', 0);
    }

    public function scopeHomeworkType(Builder $q): Builder
    {
        return $q->where('homeworks.task_type', 'homework');
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('homeworks.submission_date', '>=', now()->toDateString());
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    public static function getSingle(int $id): ?self
    {
        return self::where('id', $id)->where('is_delete', 0)->first();
    }

    /**
     * Admin homework list with filters (K-12 + HE).
     *
     * @param  array{class_name?: string, subject_name?: string, homework_date?: string,
     *               submission_date?: string, he_mode?: string, program_name?: string, batch_name?: string} $filters
     */
    public static function getRecord(array $filters = [], int $perPage = 10)
    {
        $isHE = ($filters['he_mode'] ?? '') === 'higher_ed';

        $query = self::select(
            'homeworks.*',
            'classes.name               as class_name',
            'class_sections.name        as class_section_name',
            'subjects.name              as subject_name',
            'users.name                 as created_by_name',
            'users.last_name            as created_by_last_name',
            'programs.name              as program_name',
            'batches.name               as batch_name',
            'program_levels.label       as level_label',
        )
        ->leftJoin('users',          'users.id',          '=', 'homeworks.created_by')
        ->leftJoin('classes',        'classes.id',        '=', 'homeworks.class_id')
        ->leftJoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
        ->leftJoin('subjects',       'subjects.id',       '=', 'homeworks.subject_id')
        ->leftJoin('programs',       'programs.id',       '=', 'homeworks.he_program_id')
        ->leftJoin('batches',        'batches.id',        '=', 'homeworks.he_batch_id')
        ->leftJoin('program_levels', 'program_levels.id', '=', 'homeworks.he_level_id')
        ->notDeleted()
        ->homeworkType();

        // Scope to HE or K-12
        if ($isHE) {
            $query->whereNotNull('homeworks.he_program_id');
        } else {
            $query->whereNotNull('homeworks.class_id');
        }

        if (! empty($filters['class_name'])) {
            $query->where('classes.name', 'like', '%' . $filters['class_name'] . '%');
        }
        if (! empty($filters['program_name'])) {
            $query->where('programs.name', 'like', '%' . $filters['program_name'] . '%');
        }
        if (! empty($filters['batch_name'])) {
            $query->where('batches.name', 'like', '%' . $filters['batch_name'] . '%');
        }
        if (! empty($filters['subject_name'])) {
            $query->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
        }
        if (! empty($filters['homework_date'])) {
            $query->whereDate('homeworks.homework_date', $filters['homework_date']);
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homeworks.submission_date', $filters['submission_date']);
        }

        return $query->orderByDesc('homeworks.id')->paginate($perPage);
    }

    /**
     * Teacher homework list — scoped to assigned class IDs.
     *
     * @param  int[]  $class_ids
     * @param  array{class_name?: string, subject_name?: string, homework_date?: string, submission_date?: string} $filters
     */
    public static function getRecordTeacher(array $class_ids, array $filters = [], int $perPage = 20)
    {
        $query = self::select(
            'homeworks.*',
            'classes.name           as class_name',
            'class_sections.name    as class_section_name',
            'subjects.name          as subject_name',
            'users.name             as created_by_name',
        )
        ->join('users',          'users.id',          '=', 'homeworks.created_by')
        ->leftJoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
        ->join('classes',        'classes.id',        '=', 'homeworks.class_id')
        ->join('subjects',       'subjects.id',       '=', 'homeworks.subject_id')
        ->whereIn('homeworks.class_id', $class_ids)
        ->notDeleted()
        ->homeworkType();

        if (! empty($filters['class_name'])) {
            $query->where('classes.name', 'like', '%' . $filters['class_name'] . '%');
        }
        if (! empty($filters['subject_name'])) {
            $query->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
        }
        if (! empty($filters['homework_date'])) {
            $query->whereDate('homeworks.homework_date', $filters['homework_date']);
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homeworks.submission_date', $filters['submission_date']);
        }

        return $query->orderByDesc('homeworks.id')->paginate($perPage);
    }

    /**
     * Student homework list — only shows pending (not yet submitted) homeworks.
     *
     * FIX: Accepts explicit $filters array instead of reading from Request.
     *
     * @param  array{subject_name?: string, homework_date?: string, submission_date?: string} $filters
     */
    public static function getRecordStudent(?int $class_id, int $student_id, array $filters = [], int $perPage = 20)
    {
        // Higher-Ed students have no class_id → no class-based homework.
        if ($class_id === null) {
            return self::whereRaw('1 = 0')->paginate($perPage);
        }

        $query = self::select(
            'homeworks.*',
            'classes.name   as class_name',
            'subjects.name  as subject_name',
            'users.name     as created_by_name',
        )
        ->join('users',    'users.id',    '=', 'homeworks.created_by')
        ->join('classes',  'classes.id',  '=', 'homeworks.class_id')
        ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
        ->where('homeworks.class_id', $class_id)
        ->whereNotIn('homeworks.id', function ($sub) use ($student_id) {
            $sub->select('homework_submits.homework_id')
                ->from('homework_submits')
                ->where('homework_submits.student_id', $student_id);
        })
        ->notDeleted()
        ->homeworkType();

        if (! empty($filters['subject_name'])) {
            $query->where('subjects.name', 'like', '%' . $filters['subject_name'] . '%');
        }
        if (! empty($filters['homework_date'])) {
            $query->whereDate('homeworks.homework_date', $filters['homework_date']);
        }
        if (! empty($filters['submission_date'])) {
            $query->whereDate('homeworks.submission_date', $filters['submission_date']);
        }

        return $query->orderByDesc('homeworks.id')->paginate($perPage);
    }

    /**
     * Total pending homeworks count — for dashboard badges.
     */
    public static function getTotalHomework(): int
    {
        return self::notDeleted()
            ->homeworkType()
            ->upcoming()
            ->count();
    }

    /**
     * Upcoming homeworks for the dashboard list.
     */
    public static function getRecordDashboard()
    {
        return self::select(
            'homeworks.*',
            'classes.name       as class_name',
            'subjects.name      as subject_name',
            'users.name         as created_by_name',
            'users.last_name    as created_by_last_name',
        )
        ->join('users',    'users.id',    '=', 'homeworks.created_by')
        ->join('classes',  'classes.id',  '=', 'homeworks.class_id')
        ->join('subjects', 'subjects.id', '=', 'homeworks.subject_id')
        ->notDeleted()
        ->homeworkType()
        ->upcoming()
        ->orderByDesc('homeworks.id')
        ->get();
    }
}
