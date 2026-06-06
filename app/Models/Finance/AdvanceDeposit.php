<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvanceDeposit extends Model
{
    use HasTenantScope;

    protected $table = 'advance_deposits';

    protected $fillable = [
        'tenant_id', 'student_id', 'deposit_amount', 'applied_amount',
        'remaining_amount', 'payment_method_key', 'bank_profile_id',
        'reference_no', 'status', 'journal_entry_id',
        'notes', 'created_by', 'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'deposit_amount'   => 'decimal:2',
            'applied_amount'   => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'payment_date'     => 'date',
        ];
    }

    public function student(): BelongsTo    { return $this->belongsTo(User::class, 'student_id'); }
    public function bankProfile(): BelongsTo { return $this->belongsTo(BankProfile::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function applications(): HasMany  { return $this->hasMany(AdvanceDepositApplication::class); }

    public function scopeForStudent(Builder $q, int $id): Builder { return $q->where('student_id', $id); }
    public function scopeWithBalance(Builder $q): Builder { return $q->whereIn('status', ['held', 'partially_applied']); }

    public function getIsFullyAppliedAttribute(): bool { return (float)$this->remaining_amount <= 0; }
}
