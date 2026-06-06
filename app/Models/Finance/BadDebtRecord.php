<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BadDebtRecord extends Model
{
    use HasTenantScope;

    protected $table = 'bad_debt_records';

    protected $fillable = [
        'tenant_id', 'student_id', 'fee_invoice_id',
        'written_off_amount', 'write_off_date', 'reason',
        'journal_entry_id', 'recovered_amount', 'recovery_journal_entry_id',
        'status', 'approved_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'written_off_amount' => 'decimal:2',
            'recovered_amount'   => 'decimal:2',
            'write_off_date'     => 'date',
        ];
    }

    public function student(): BelongsTo               { return $this->belongsTo(User::class, 'student_id'); }
    public function invoice(): BelongsTo               { return $this->belongsTo(Invoice::class, 'fee_invoice_id'); }
    public function journalEntry(): BelongsTo          { return $this->belongsTo(JournalEntry::class); }
    public function recoveryJournalEntry(): BelongsTo  { return $this->belongsTo(JournalEntry::class, 'recovery_journal_entry_id'); }
    public function approvedBy(): BelongsTo            { return $this->belongsTo(User::class, 'approved_by'); }

    public function scopeForStudent(Builder $q, int $id): Builder { return $q->where('student_id', $id); }
    public function scopeWrittenOff(Builder $q): Builder { return $q->whereIn('status', ['written_off', 'partially_recovered']); }

    public function getRecoverableAmountAttribute(): float
    {
        return max(0, round((float)$this->written_off_amount - (float)$this->recovered_amount, 2));
    }
}
