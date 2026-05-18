<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Subject model.
 *
 * STATUS CONVENTION (academic models):  0 = Active  |  1 = Inactive
 * IS_DELETE convention:                 0 = Exists  |  1 = Soft-deleted
 */
class Subject extends Model
{
    use HasTenantScope;

    protected $table = 'subjects';

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'author',
        'type',
        'subject_type',
        'program_id',
        'program_level_id',
        'credit_hour',
        'theory_full_marks',
        'theory_pass_marks',
        'practical_full_marks',
        'practical_pass_marks',
        'theory_credit_hour',
        'practical_credit_hour',
        'calculate_marks',
        'status',
        'is_delete',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'credit_hour'            => 'decimal:2',
            'theory_full_marks'      => 'integer',
            'theory_pass_marks'      => 'integer',
            'practical_full_marks'   => 'integer',
            'practical_pass_marks'   => 'integer',
            'theory_credit_hour'     => 'decimal:2',
            'practical_credit_hour'  => 'decimal:2',
        ];
    }

    // ══════════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════════

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** HE: the program level this subject is assigned to. */
    public function programLevel()
    {
        return $this->belongsTo(\App\Models\HigherEd\ProgramLevel::class, 'program_level_id');
    }

    /** Class-subject assignments that include this subject. */
    public function classSubjects()
    {
        return $this->hasMany(\App\Models\ClassSubjectModel::class ?? Model::class, 'subject_id')
                    ->where('is_delete', 0);
    }

    /** Timetable slots for this subject. */
    public function timetableSlots()
    {
        return $this->hasMany(ClassSubjectTimetableModel::class, 'subject_id');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // QUERY SCOPES (use these instead of calling Request inside the model)
    // ══════════════════════════════════════════════════════════════════════════

    /** Active and not deleted — use in dropdowns and operational queries. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('subjects.status', 0)->where('subjects.is_delete', 0);
    }

    /** Not soft-deleted. */
    public function scopeNotDeleted(Builder $q): Builder
    {
        return $q->where('subjects.is_delete', 0);
    }

    /** Filter by name (partial match). */
    public function scopeSearchName(Builder $q, ?string $name): Builder
    {
        return $name ? $q->where('subjects.name', 'like', '%' . $name . '%') : $q;
    }

    /** Filter by code (partial match). */
    public function scopeSearchCode(Builder $q, ?string $code): Builder
    {
        return $code ? $q->where('subjects.code', 'like', '%' . $code . '%') : $q;
    }

    /** Filter by type. */
    public function scopeOfType(Builder $q, ?string $type): Builder
    {
        return $type !== null && $type !== '' ? $q->where('subjects.type', $type) : $q;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // STATIC HELPERS  (kept for controller back-compat; delegate to scopes)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Paginated admin list — filters passed explicitly, NOT read from request().
     */
    public static function getRecord(
        ?string $name = null,
        ?string $code = null,
        ?string $type = null,
        ?string $date = null,
        int     $perPage = 10,
        ?string $status = null,
        ?string $calculateMarks = null
    ) {
        return static::select('subjects.*', 'users.name as created_by_name')
            ->leftJoin('users', 'users.id', '=', 'subjects.created_by')
            ->notDeleted()
            ->searchName($name)
            ->searchCode($code)
            ->ofType($type)
            ->when($status !== null && $status !== '', fn ($q) => $q->where('subjects.status', $status))
            ->when($calculateMarks !== null && $calculateMarks !== '', fn ($q) => $q->where('subjects.calculate_marks', $calculateMarks))
            ->when($date, fn ($q) => $q->whereDate('subjects.created_at', $date))
            ->orderByDesc('subjects.id')
            ->paginate($perPage);
    }

    /**
     * Single subject — validates tenant scope via HasTenantScope + is_delete.
     * Returns null if not found or soft-deleted (safe for 404 handling in controller).
     */
    public static function getSingle(int $id): ?self
    {
        return static::where('subjects.id', $id)->where('subjects.is_delete', 0)->first();
    }

    /**
     * Active subjects for dropdowns.
     * status=0 means Active in academic models.
     * Sorted alphabetically.
     */
    public static function getSubject(): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()->orderBy('name')->get();
    }

    /**
     * All subjects (including inactive but not deleted) — for admin lists.
     */
    public static function getAllSubjects(): \Illuminate\Database\Eloquent\Collection
    {
        return static::notDeleted()->orderBy('name')->get();
    }

    // ══════════════════════════════════════════════════════════════════════════
    // ACCESSORS
    // ══════════════════════════════════════════════════════════════════════════

    public function getFullMarksAttribute(): int
    {
        return (int) $this->theory_full_marks + (int) $this->practical_full_marks;
    }

    public function getPassMarksAttribute(): int
    {
        return (int) $this->theory_pass_marks + (int) $this->practical_pass_marks;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status == 0 && $this->is_delete == 0;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status == 0 ? 'Active' : 'Inactive';
    }
}
