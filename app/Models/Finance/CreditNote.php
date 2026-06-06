<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    use HasTenantScope;

    protected $table = 'fee_credit_notes_v2';

    protected $fillable = [
        'tenant_id', 'credit_note_no', 'student_id', 'fee_invoice_id',
        'fee_invoice_line_id', 'amount', 'reason', 'type', 'status',
        'journal_entry_id', 'approved_by', 'approved_at', 'created_by', 'notes',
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
    public function invoiceLine(): BelongsTo  { return $this->belongsTo(InvoiceLine::class, 'fee_invoice_line_id'); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function approvedBy(): BelongsTo   { return $this->belongsTo(User::class, 'approved_by'); }

    public function scopeForStudent(Builder $q, int $id): Builder { return $q->where('student_id', $id); }
    public function scopeApproved(Builder $q): Builder { return $q->where('status', 'approved'); }
    public function scopePending(Builder $q): Builder  { return $q->where('status', 'draft'); }

    public function isDraft(): bool    { return $this->status === 'draft'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isApplied(): bool  { return $this->status === 'applied'; }
}
