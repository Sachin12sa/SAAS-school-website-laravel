<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Book Issue Model
 *
 * SECURITY FIX: getSummary() and getFineSummary() previously used raw
 * DB::table('book_issues') which BYPASSES HasTenantScope, causing cross-tenant
 * data leaks — all schools' library stats were mixed together.
 *
 * Fixed by rewriting both methods to use the Eloquent query builder (self::)
 * so the global tenant scope is automatically applied.
 */
class BookIssue extends Model
{
    use HasTenantScope;

    protected $table = 'book_issues';

    protected $fillable = [
        'tenant_id',
        'book_id',
        'member_id',
        'issue_date',
        'due_date',
        'return_date',
        'fine_per_day',
        'fine_amount',
        'fine_status',
        'fine_payment_method',
        'fine_paid_at',
        'fine_collected_by',
        'fine_note',
        'book_condition',
        'damage_charge',
        'damage_note',
        'return_type',
        'status',
        'note',
        'created_by',
        'returned_by',
        'is_delete',
        'renewal_count',
        'last_renewed_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date'     => 'date',
            'due_date'       => 'date',
            'return_date'    => 'date',
            'fine_paid_at'   => 'datetime',
            'last_renewed_at'=> 'datetime',
            'fine_per_day'   => 'float',    // changed to float for fractional rates
            'fine_amount'    => 'float',
            'damage_charge'  => 'float',
            'renewal_count'  => 'integer',
        ];
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    /**
     * BUG 2 FIX: fine_status_badge was used in views but never existed on the model.
     * Returns an HTML badge string for the fine status.
     */
    public function getFineStatusBadgeAttribute(): string
    {
        return match ($this->fine_status) {
            'unpaid' => '<span class="badge bg-danger">Unpaid</span>',
            'paid'   => '<span class="badge bg-success">Paid</span>',
            'waived' => '<span class="badge bg-secondary">Waived</span>',
            'none'   => '<span class="badge bg-light text-dark border">No Fine</span>',
            default  => '<span class="badge bg-light text-muted">' . e($this->fine_status) . '</span>',
        };
    }

    /**
     * Calculate live accruing fine for overdue books.
     */
    public function getLiveFineAttribute(): float
    {
        if ($this->status === 'overdue' && $this->due_date) {
            $days = max(0, (int) Carbon::parse($this->due_date)->startOfDay()->diffInDays(now()->startOfDay()));
            return $days * (float) $this->fine_per_day;
        }
        return (float) $this->fine_amount;
    }

    // ══════════════════════════════════════════════════════════════════════
    // RELATIONSHIPS
    // ══════════════════════════════════════════════════════════════════════

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function fineCollector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fine_collected_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ══════════════════════════════════════════════════════════════════════
    // QUERY SCOPES
    // ══════════════════════════════════════════════════════════════════════

    public function scopeNotDeleted(Builder $q): Builder
    {
        return $q->where('book_issues.is_delete', 0);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('book_issues.status', ['issued', 'overdue'])->where('book_issues.is_delete', 0);
    }

    // ══════════════════════════════════════════════════════════════════════
    // DATE HELPER
    // ══════════════════════════════════════════════════════════════════════

    public static function dateStr($date): string
    {
        if ($date instanceof Carbon) return $date->format('Y-m-d');
        return substr((string) $date, 0, 10);
    }

    // ══════════════════════════════════════════════════════════════════════
    // STATIC QUERY METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Paginated issue list with filters.
     *
     * @param  array{member_name?: string, book_id?: int, status?: string} $filters
     */
    public static function getRecord(array $filters = [], int $perPage = 15)
    {
        $query = self::join('books as b', 'b.id', '=', 'book_issues.book_id')
            ->join('users as m', 'm.id', '=', 'book_issues.member_id')
            ->select(
                'book_issues.*',
                'b.title            as book_title',
                'b.author           as book_author',
                'm.name             as member_name',
                'm.last_name        as member_last_name',
                'm.user_type        as member_type',
                'm.admission_number',
            )
            ->notDeleted();

        if (! empty($filters['member_name'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('m.name',       'like', '%' . $filters['member_name'] . '%')
                  ->orWhere('m.last_name','like', '%' . $filters['member_name'] . '%');
            });
        }
        if (! empty($filters['book_id'])) {
            $query->where('book_issues.book_id', $filters['book_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('book_issues.status', $filters['status']);
        }

        return $query->orderByDesc('book_issues.issue_date')->paginate($perPage);
    }

    /**
     * All issues for a specific member.
     */
    public static function getMemberBooks(int $member_id)
    {
        return self::with('book')
            ->where('member_id', $member_id)
            ->where('is_delete', 0)
            ->orderByDesc('issue_date')
            ->get();
    }

    /**
     * All fine records for a member.
     */
    public static function getMemberFines(int $member_id)
    {
        return self::with('book')
            ->where('member_id', $member_id)
            ->where('is_delete', 0)
            ->where(function ($q) {
                $q->whereIn('fine_status', ['unpaid', 'waived', 'paid'])
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'overdue')->where('fine_per_day', '>', 0);
                  });
            })
            ->orderByDesc('due_date')
            ->get();
    }

    /**
     * Summary stats for the issue list header cards.
     *
     * SECURITY FIX: Was using DB::table() which bypassed HasTenantScope.
     * Now uses self:: so queries are automatically scoped to the current tenant.
     */
    public static function getSummary(): array
    {
        // Auto-mark overdue books (tenant-scoped via Eloquent)
        self::where('status', 'issued')
            ->where('due_date', '<', now()->toDateString())
            ->where('is_delete', 0)
            ->update(['status' => 'overdue', 'updated_at' => now()]);

        $totalCopies = (int) Book::where('is_delete', 0)->sum('quantity');
        $booksOut    = (int) self::whereIn('status', ['issued', 'overdue'])->where('is_delete', 0)->count();

        return [
            'total_books'      => Book::where('is_delete', 0)->count(),
            'total_copies'     => $totalCopies,
            'total_issued'     => self::where('status', 'issued')->where('is_delete', 0)->count(),
            'overdue'          => self::where('status', 'overdue')->where('is_delete', 0)->count(),
            'total_out'        => $booksOut,
            'available_copies' => $totalCopies - $booksOut,
        ];
    }

    /**
     * Fine summary for the fines dashboard.
     *
     * SECURITY FIX: Was using DB::table() which bypassed HasTenantScope,
     * mixing all tenants' fine amounts. Now uses self:: (tenant-scoped).
     */
    public static function getFineSummary(): array
    {
        // Unpaid settled fines (status = returned, fine_status = unpaid)
        $unpaidCount = self::where('status', 'returned')
            ->where('fine_status', 'unpaid')
            ->where('is_delete', 0)
            ->count();

        $unpaidTotal = (float) self::where('status', 'returned')
            ->where('fine_status', 'unpaid')
            ->where('is_delete', 0)
            ->sum('fine_amount');

        // Still-accruing overdue fines — must be calculated per-row
        $overdueRows = self::where('status', 'overdue')
            ->where('fine_per_day', '>', 0)
            ->whereNotIn('fine_status', ['waived', 'paid'])
            ->where('is_delete', 0)
            ->select('due_date', 'fine_per_day')
            ->get();

        $accruingTotal = 0;
        foreach ($overdueRows as $row) {
            $days           = (int) Carbon::parse(self::dateStr($row->due_date))
                                          ->startOfDay()
                                          ->diffInDays(now()->startOfDay());
            $accruingTotal += $days * (int) $row->fine_per_day;
        }

        return [
            'unpaid_count'   => $unpaidCount,
            'unpaid_total'   => $unpaidTotal,
            'accruing_count' => (int) $overdueRows->count(),
            'accruing_total' => (float) $accruingTotal,
            'paid_total'     => (float) self::where('fine_status', 'paid')->where('is_delete', 0)->sum('fine_amount'),
            'waived_total'   => (float) self::where('fine_status', 'waived')->where('is_delete', 0)->sum('fine_amount'),
        ];
    }
}
