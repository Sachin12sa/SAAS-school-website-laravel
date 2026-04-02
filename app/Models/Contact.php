<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'email', 'phone', 'subject', 'message', 'is_read',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeUnread($q) { return $q->where('is_read', false); }
    public function markRead(): void { $this->update(['is_read' => true]); }
}