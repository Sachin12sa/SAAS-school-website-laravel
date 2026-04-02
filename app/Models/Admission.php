<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_name', 'date_of_birth', 'gender',
        'applying_for_class', 'parent_name', 'parent_email',
        'parent_phone', 'address', 'message', 'status',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopePending($q)  { return $q->where('status', 'pending'); }
    public function scopeAccepted($q) { return $q->where('status', 'accepted'); }
}