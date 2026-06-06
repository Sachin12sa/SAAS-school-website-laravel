<?php

namespace App\Models\Finance;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasTenantScope;

    protected $table = 'fee_invoices_v2';

    protected $fillable = [
        'tenant_id', 'invoice_no', 'student_id', 'class_id',
        'academic_session_id', 'fiscal_year_id', 'payment_period_id',
        'status', 'subtotal', 'discount_total', 'net_amount',
        'paid_amount', 'balance', 'due_date',
        'published_at', 'cancelled_at', 'cancellation_reason',
        'is_locked', 'journal_entry_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'       => 'decimal:2',
            'discount_total' => 'decimal:2',
            'net_amount'     => 'decimal:2',
            'paid_amount'    => 'decimal:2',
            'balance'        => 'decimal:2',
            'due_date'       => 'date',
            'published_at'   => 'datetime',
            'cancelled_at'   => 'datetime',
            'is_locked'      => 'boolean',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function paymentPeriod(): BelongsTo
    {
        return $this->belongsTo(PaymentPeriod::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'fee_invoice_id')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'fee_invoice_id');
    }

    // ── Status helpers ───────────────────────────────────────────────────────

    public function isDraft(): bool    { return $this->status === 'draft'; }
    public function isPublished(): bool { return in_array($this->status, ['published', 'partial', 'paid']); }
    public function isCancelled(): bool { return in_array($this->status, ['cancelled', 'void']); }
    public function isPaid(): bool     { return $this->status === 'paid'; }
    public function isPartial(): bool  { return $this->status === 'partial'; }

    public function isEditable(): bool
    {
        return $this->isDraft() && !$this->is_locked;
    }

    public function isPayable(): bool
    {
        return $this->isPublished() && !$this->isPaid() && !$this->isCancelled();
    }

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'draft'      => '<span class="badge bg-secondary">Draft</span>',
            'published'  => '<span class="badge bg-primary">Published</span>',
            'partial'    => '<span class="badge bg-warning text-dark">Partial</span>',
            'paid'       => '<span class="badge bg-success">Paid</span>',
            'cancelled'  => '<span class="badge bg-danger">Cancelled</span>',
            'void'       => '<span class="badge bg-dark">Void</span>',
            default      => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date
            && $this->due_date->isPast()
            && !$this->isPaid()
            && !$this->isCancelled();
    }

    // ── Recalculate totals from lines ────────────────────────────────────────

    public function recalculate(): static
    {
        $this->load('lines');

        $subtotal      = round((float) $this->lines->sum('unit_amount'), 2);
        $discountTotal = round((float) $this->lines->sum('discount_amount'), 2);
        $netAmount     = round((float) $this->lines->sum('net_amount'), 2);
        $balance       = round(max(0, $netAmount - (float) $this->paid_amount), 2);

        $this->update([
            'subtotal'       => $subtotal,
            'discount_total' => $discountTotal,
            'net_amount'     => $netAmount,
            'balance'        => $balance,
        ]);

        return $this;
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeForSession(Builder $query, int $sessionId): Builder
    {
        return $query->where('academic_session_id', $sessionId);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'partial', 'paid']);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'partial']);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'partial'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString());
    }
}
