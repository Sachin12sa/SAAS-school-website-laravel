<?php

namespace App\Models\Finance;

use App\Models\FeeType;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebitNote extends Model
{
    use HasTenantScope;

    protected $table = 'fee_debit_notes';

    protected $fillable = [
        'tenant_id', 'debit_note_no', 'student_id', 'fee_invoice_id',
        'amount', 'fee_type_id', 'description', 'reason', 'status',
        'journal_entry_id', 'approved_by', 'approved_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo      { return $this->belongsTo(User::class, 'student_id'); }
    public function invoice(): BelongsTo      { return $this->belongsTo(Invoice::class, 'fee_invoice_id'); }
    public function feeType(): BelongsTo      { return $this->belongsTo(FeeType::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function approvedBy(): BelongsTo   { return $this->belongsTo(User::class, 'approved_by'); }

    public function scopeForStudent(Builder $q, int $id): Builder { return $q->where('student_id', $id); }
    public function scopePending(Builder $q): Builder  { return $q->where('status', 'draft'); }
    public function scopeApproved(Builder $q): Builder { return $q->where('status', 'approved'); }

    public function isDraft(): bool    { return $this->status === 'draft'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isApplied(): bool  { return $this->status === 'applied'; }
}
