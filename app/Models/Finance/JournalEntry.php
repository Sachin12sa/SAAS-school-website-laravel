<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntry extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'entry_no', 'entry_date', 'description',
        'source_type', 'source_id', 'fiscal_year_id', 'academic_session_id',
        'is_reversed', 'reversed_by_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'is_reversed' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_by_id');
    }

    public function getTotalDebitAttribute(): float
    {
        return (float) $this->lines->sum('debit');
    }

    public function getTotalCreditAttribute(): float
    {
        return (float) $this->lines->sum('credit');
    }

    public function getIsBalancedAttribute(): bool
    {
        return bccomp((string) $this->total_debit, (string) $this->total_credit, 2) === 0;
    }

    public function scopeForFiscalYear(Builder $query, int $fiscalYearId): Builder
    {
        return $query->where('fiscal_year_id', $fiscalYearId);
    }

    public function scopeForAcademicSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('academic_session_id', $sessionId);
    }

    public function scopeNotReversed(Builder $query): Builder
    {
        return $query->where('is_reversed', false);
    }
}
