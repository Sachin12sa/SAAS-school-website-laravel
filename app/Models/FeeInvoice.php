<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FeeInvoice extends Model
{
    use HasTenantScope;

    protected $table    = 'fee_invoices';
    protected $fillable = [
        'tenant_id', 'invoice_no', 'student_id', 'fee_ids',
        'total_amount', 'discount_amount', 'net_amount',
        'status', 'sent_at', 'sent_via', 'created_by', 'due_date', 'notes',
    ];

    protected $casts = [
        'fee_ids'        => 'array',
        'total_amount'   => 'float',
        'discount_amount'=> 'float',
        'net_amount'     => 'float',
        'sent_at'        => 'datetime',
        'due_date'       => 'date',
    ];

    public function student()   { return $this->belongsTo(User::class, 'student_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    /** Load the student_fees referenced in fee_ids */
    public function fees(): \Illuminate\Database\Eloquent\Collection
    {
        return StudentFee::with('feeType')->whereIn('id', $this->fee_ids ?? [])->get();
    }

    public static function generateNumber(int $studentId): string
    {
        $last = static::max('id') ?? 0;
        return 'INV-' . now()->format('Y') . '-' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }
}
