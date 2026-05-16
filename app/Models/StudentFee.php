<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StudentFee extends Model
{
    use HasTenantScope;

    protected $table = 'student_fees';

    protected $fillable = [
        'tenant_id', 'student_id', 'class_id', 'fee_type_id',
        'recurring_billing_schedule_id', 'source_type', 'source_id', 'billing_period',
        'amount', 'discount_type', 'discount_value', 'discount_reason', 'final_amount',
        'due_date', 'paid_amount', 'status',
        'payment_date', 'payment_method', 'transaction_id',
        'remarks', 'is_delete', 'created_by', 'collected_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date'      => 'date',
            'payment_date'  => 'date',
            'billing_period'=> 'date',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function payments()
    {
        return $this->hasMany(FeePayment::class, 'student_fee_id');
    }

    public function recurringSchedule()
    {
        return $this->belongsTo(RecurringBillingSchedule::class, 'recurring_billing_schedule_id');
    }

    // ── Accessors ──────────────────────────────────────────────────────────

    public function getBalanceAttribute(): float
    {
        return (float) ($this->final_amount - $this->paid_amount);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'paid'
            && $this->due_date !== null
            && $this->due_date->isPast();
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'paid'    => '<span class="badge bg-success">Paid</span>',
            'partial' => '<span class="badge bg-warning text-dark">Partial</span>',
            default   => '<span class="badge bg-danger">Pending</span>',
        };
    }

    // ── Queries ────────────────────────────────────────────────────────────

    /**
     * Paginated fee list with filters.  All tenant-scoped via HasTenantScope.
     */
    public static function getRecord(array $filters = [])
    {
        $q = self::withoutEagerLoads()
            ->where('student_fees.is_delete', 0)
            ->join('users as s',               's.id',  '=', 'student_fees.student_id')
            ->leftJoin('class_sections as cs', 'cs.id', '=', 's.section_id')
            ->leftJoin('classes as c',         'c.id',  '=', 'student_fees.class_id')
            ->leftJoin('fee_types as ft',      'ft.id', '=', 'student_fees.fee_type_id')
            ->select(
                // Explicit student_fees columns — avoids conflict with ft.amount / ft.status / ft.is_delete
                'student_fees.id',
                'student_fees.tenant_id',
                'student_fees.student_id',
                'student_fees.class_id',
                'student_fees.fee_type_id',
                'student_fees.amount',
                'student_fees.discount_type',
                'student_fees.discount_value',
                'student_fees.discount_reason',
                'student_fees.final_amount',
                'student_fees.due_date',
                'student_fees.paid_amount',
                'student_fees.status',
                'student_fees.payment_date',
                'student_fees.payment_method',
                'student_fees.transaction_id',
                'student_fees.remarks',
                'student_fees.is_delete',
                'student_fees.created_by',
                'student_fees.collected_by',
                'student_fees.created_at',
                'student_fees.updated_at',
                // Joined columns
                's.name as student_name', 's.last_name as student_last_name',
                's.admission_number',
                'ft.name as fee_type_name',
                'c.name as class_name',
                'cs.name as section_name'
            );

        if (!empty($filters['student_id'])) {
            $q->where('student_fees.student_id', $filters['student_id']);
        }
        if (!empty($filters['class_id'])) {
            $q->where('student_fees.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $q->where('s.section_id', $filters['section_id']);
        }
        if (!empty($filters['fee_type_id'])) {
            $q->where('student_fees.fee_type_id', $filters['fee_type_id']);
        }
        if (!empty($filters['due_date'])) {
            $q->where('student_fees.due_date', $filters['due_date']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $q->whereIn('student_fees.status', ['pending', 'partial'])
                  ->where('student_fees.due_date', '<', now()->toDateString());
            } else {
                $q->where('student_fees.status', $filters['status']);
            }
        }

        return $q->orderByDesc('student_fees.created_at')->paginate(20);
    }

    public static function getStudentFees(int $studentId)
    {
        return self::with('feeType')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->orderByDesc('due_date')
            ->get();
    }

    /**
     * One row per student — aggregated totals for the grouped list view.
     * Uses DB::table() so we can GROUP BY; tenant_id applied manually.
     */
    public static function getGroupedByStudent(array $filters = [])
    {
        $tenantId = tenancy()->initialized ? tenant('id') : null;

        $q = DB::table('student_fees as sf')
            ->join('users as s',               's.id',  '=', 'sf.student_id')
            ->leftJoin('class_sections as cs', 'cs.id', '=', 's.section_id')
            ->leftJoin('classes as c',         'c.id',  '=', 'sf.class_id')
            ->where('sf.is_delete', 0)
            ->when($tenantId, fn($q) => $q->where('sf.tenant_id', $tenantId))
            ->select([
                'sf.student_id',
                'sf.class_id',
                's.name as student_name',
                's.last_name as student_last_name',
                's.admission_number',
                'c.name as class_name',
                'cs.name as section_name',
                DB::raw('COUNT(sf.id) as fee_count'),
                DB::raw('COALESCE(SUM(sf.final_amount), 0) as total_amount'),
                DB::raw('COALESCE(SUM(sf.paid_amount), 0) as total_paid'),
                DB::raw('COALESCE(SUM(sf.final_amount - sf.paid_amount), 0) as total_balance'),
                DB::raw('SUM(CASE WHEN sf.status = "paid"    THEN 1 ELSE 0 END) as paid_count'),
                DB::raw('SUM(CASE WHEN sf.status = "pending" THEN 1 ELSE 0 END) as pending_count'),
                DB::raw('SUM(CASE WHEN sf.status = "partial" THEN 1 ELSE 0 END) as partial_count'),
                DB::raw('SUM(CASE WHEN sf.status != "paid" AND sf.due_date IS NOT NULL AND sf.due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_count'),
            ])
            ->groupBy('sf.student_id', 'sf.class_id', 's.name', 's.last_name', 's.admission_number', 'c.name', 'cs.name');

        if (!empty($filters['class_id'])) {
            $q->where('sf.class_id', $filters['class_id']);
        }
        if (!empty($filters['section_id'])) {
            $q->where('s.section_id', $filters['section_id']);
        }
        if (!empty($filters['student_id'])) {
            $q->where('sf.student_id', $filters['student_id']);
        }
        if (!empty($filters['fee_type_id'])) {
            $q->where('sf.fee_type_id', $filters['fee_type_id']);
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $q->whereIn('sf.status', ['pending', 'partial'])
                  ->where('sf.due_date', '<', now()->toDateString());
            } else {
                $q->where('sf.status', $filters['status']);
            }
        }

        return $q->orderBy('s.name')->paginate(25);
    }

    /** Individual fees for one student — returned as JSON-friendly array for AJAX expand. */
    public static function getStudentFeesForAjax(int $studentId): array
    {
        return self::with('feeType')
            ->where('student_id', $studentId)
            ->where('is_delete', 0)
            ->orderByDesc('due_date')
            ->get()
            ->map(fn($f) => [
                'id'             => $f->id,
                'fee_type'       => $f->feeType?->name ?? '—',
                'amount'         => $f->amount,
                'final_amount'   => $f->final_amount,
                'paid_amount'    => $f->paid_amount,
                'balance'        => $f->final_amount - $f->paid_amount,
                'status'         => $f->status,
                'due_date'       => $f->due_date?->toDateString() ?? null,
                'payment_method' => $f->payment_method,
            ])
            ->toArray();
    }

    /** Dashboard summary — tenant-scoped automatically. */
    public static function getSummary(): array
    {
        $base = self::where('is_delete', 0);

        return [
            'total_collected' => (clone $base)->where('status', 'paid')->sum('paid_amount'),
            'total_pending'   => (clone $base)->whereIn('status', ['pending', 'partial'])
                                              ->selectRaw('COALESCE(SUM(final_amount - paid_amount), 0) as bal')
                                              ->value('bal') ?? 0,
            'total_partial'   => (clone $base)->where('status', 'partial')->count(),
            'overdue'         => (clone $base)->whereIn('status', ['pending', 'partial'])
                                              ->where('due_date', '<', now()->toDateString())
                                              ->count(),
        ];
    }
}
