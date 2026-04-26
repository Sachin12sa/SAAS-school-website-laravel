<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffPayslip extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'payslip_no', 'salary_year', 'salary_month',
        'staff_salary_template_id', 'salary_from', 'salary_to', 'payment_date',
        'basic_salary', 'overtime_hours', 'overtime_amount',
        'total_earnings', 'total_deductions', 'advance_deduction', 'net_salary',
        'payment_method', 'transaction_id', 'status', 'remarks',
        'created_by', 'paid_by', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'salary_from' => 'date',
            'salary_to' => 'date',
            'payment_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function items()
    {
        return $this->hasMany(StaffPayslipItem::class)->orderBy('type')->orderBy('sort_order')->orderBy('id');
    }

    public function earnings()
    {
        return $this->hasMany(StaffPayslipItem::class)->where('type', 'earning')->orderBy('sort_order')->orderBy('id');
    }

    public function deductions()
    {
        return $this->hasMany(StaffPayslipItem::class)->where('type', 'deduction')->orderBy('sort_order')->orderBy('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function getMonthNameAttribute(): string
    {
        return \Carbon\Carbon::createFromDate((int) $this->salary_year, (int) $this->salary_month, 1)->format('F Y');
    }

    public static function nextPayslipNo(): string
    {
        $prefix = 'PS-' . now()->format('Ym') . '-';
        $last = self::where('payslip_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('payslip_no');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        do {
            $number = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = self::where('payslip_no', $number)->exists();
            $next++;
        } while ($exists);

        return $number;
    }
}
