<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasTenantScope;

    protected $table = 'fee_payments_v2';

    protected $fillable = [
        'tenant_id', 'receipt_no', 'fee_invoice_id', 'student_id',
        'amount', 'payment_method_key', 'bank_profile_id',
        'transaction_reference', 'gateway_pidx', 'gateway_provider',
        'journal_entry_id', 'idempotency_key', 'notes',
        'collected_by', 'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'fee_invoice_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function bankProfile(): BelongsTo
    {
        return $this->belongsTo(BankProfile::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'fee_payment_id');
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payment_method_key) {
            'cash'          => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            'khalti'        => 'Khalti',
            'esewa'         => 'eSewa',
            'connectips'    => 'ConnectIPS',
            default         => ucfirst($this->payment_method_key),
        };
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeForDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('payment_date', [$from, $to]);
    }

    public function scopeByMethod(Builder $query, string $method): Builder
    {
        return $query->where('payment_method_key', $method);
    }
}
