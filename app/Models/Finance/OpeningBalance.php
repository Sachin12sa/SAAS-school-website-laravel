<?php

namespace App\Models\Finance;

use App\Models\AcademicSessionModel;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpeningBalance extends Model
{
    use HasTenantScope;

    protected $table = 'opening_balances';

    protected $fillable = [
        'tenant_id', 'student_id', 'academic_session_id',
        'opening_debit', 'opening_credit',
        'source_description', 'journal_entry_id',
        'created_by', 'verified',
    ];

    protected function casts(): array
    {
        return [
            'opening_debit'  => 'decimal:2',
            'opening_credit' => 'decimal:2',
            'verified'       => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('academic_session_id', $sessionId);
    }

    public function scopeUnverified(Builder $query): Builder
    {
        return $query->where('verified', false);
    }

    /**
     * Net position: positive = student owes money, negative = student has credit.
     */
    public function getNetBalanceAttribute(): float
    {
        return round((float) $this->opening_debit - (float) $this->opening_credit, 2);
    }
}
