<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryIssue extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'designation_id', 'issue_to_user_id', 'issue_date',
        'due_date', 'return_date', 'remarks', 'issued_by',
    ];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'due_date' => 'date', 'return_date' => 'date'];
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function issueTo()
    {
        return $this->belongsTo(User::class, 'issue_to_user_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function items()
    {
        return $this->hasMany(InventoryIssueItem::class);
    }
}
