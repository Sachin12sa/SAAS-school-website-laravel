<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    use HasTenantScope;

    protected $table = 'import_batches';

    protected $fillable = [
        'tenant_id', 'user_id', 'filename', 'file_path',
        'status', 'mode', 'entity_type', 'created_ids',
        'mapped_class_id', 'mapped_section_id',
        'csv_class_pairs', 'class_mapping',
        'column_mapping', 'ai_analysis', 'column_map_confirmed',
        'total_rows', 'processed_rows', 'failed_rows',
        'errors', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'errors'               => 'array',
            'created_ids'          => 'array',
            'csv_class_pairs'      => 'array',
            'class_mapping'        => 'array',
            'column_mapping'       => 'array',
            'ai_analysis'          => 'array',
            'column_map_confirmed' => 'boolean',
            'completed_at'         => 'datetime',
        ];
    }

    // ── Scopes ──────────────────────────────────────────────────────────

    /** Batches still in progress */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', ['queued', 'processing']);
    }

    /** Explicit tenant scope (escape hatch for cross-tenant super admin) */
    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ── Relationships ────────────────────────────────────────────────────

    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
