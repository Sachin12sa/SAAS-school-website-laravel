<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelViolation extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'hostel_id', 'hostel_rule_id', 'title', 'description', 'fine_amount',
        'fine_status', 'fine_payment_method', 'fine_paid_at', 'fine_collected_by', 'fine_note',
        'reported_at', 'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'fine_amount' => 'decimal:2',
            'fine_paid_at' => 'date',
            'reported_at' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }

    public function rule()
    {
        return $this->belongsTo(HostelRule::class, 'hostel_rule_id');
    }
}
