<?php

namespace App\Models\Finance;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\FeeType;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeStructureMatrix extends Model
{
    use HasTenantScope;

    protected $table = 'fee_structure_matrix';

    protected $fillable = [
        'tenant_id', 'fee_type_id', 'class_id', 'section_id',
        'program_id', 'program_level_id',
        'academic_session_id', 'payment_period_id', 'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ClassSectionModel::class, 'section_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    // ── Higher Education relations ───────────────────────────────────────────

    public function program(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\Program::class, 'program_id');
    }

    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\ProgramLevel::class, 'program_level_id');
    }

    public function scopeForProgram(Builder $query, int $programId): Builder
    {
        return $query->where('program_id', $programId);
    }

    public function scopeForProgramLevel(Builder $query, int $levelId): Builder
    {
        return $query->where('program_level_id', $levelId);
    }

    /**
     * Get the fee amount for a Higher-Ed program + level.
     */
    public static function getProgramAmount(int $feeTypeId, int $programId, ?int $levelId, int $sessionId): ?float
    {
        // Level-specific first
        if ($levelId) {
            $entry = static::where('fee_type_id', $feeTypeId)
                ->where('program_id', $programId)
                ->where('program_level_id', $levelId)
                ->where('academic_session_id', $sessionId)
                ->first();
            if ($entry) {
                return (float) $entry->amount;
            }
        }

        // Program-wide fallback (level null)
        $entry = static::where('fee_type_id', $feeTypeId)
            ->where('program_id', $programId)
            ->whereNull('program_level_id')
            ->where('academic_session_id', $sessionId)
            ->first();

        return $entry ? (float) $entry->amount : null;
    }

    public function paymentPeriod(): BelongsTo
    {
        return $this->belongsTo(PaymentPeriod::class);
    }

    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('academic_session_id', $sessionId);
    }

    public function scopeForClass(Builder $query, int $classId): Builder
    {
        return $query->where('class_id', $classId);
    }

    public function scopeForFeeType(Builder $query, int $feeTypeId): Builder
    {
        return $query->where('fee_type_id', $feeTypeId);
    }

    /**
     * Find the specific amount for a student's class/section.
     * Checks section-specific first, then falls back to class-level.
     */
    public static function getAmount(int $feeTypeId, int $classId, ?int $sectionId, int $sessionId, ?int $periodId = null): ?float
    {
        // Try section-specific first
        if ($sectionId) {
            $entry = static::where('fee_type_id', $feeTypeId)
                ->where('class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('academic_session_id', $sessionId)
                ->where('payment_period_id', $periodId)
                ->first();

            if ($entry) {
                return (float) $entry->amount;
            }
        }

        // Fall back to class-level (section_id = null)
        $entry = static::where('fee_type_id', $feeTypeId)
            ->where('class_id', $classId)
            ->whereNull('section_id')
            ->where('academic_session_id', $sessionId)
            ->where('payment_period_id', $periodId)
            ->first();

        return $entry ? (float) $entry->amount : null;
    }
}
