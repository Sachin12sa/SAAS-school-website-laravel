<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically scopes every Eloquent query to the current tenant.
 * Apply this trait to every model that has a tenant_id column.
 * Works in single-database tenancy mode — no per-tenant DB needed.
 */
trait HasTenantScope
{
    public static function bootHasTenantScope(): void
    {
        // Auto-inject tenant_id on create
        static::creating(function (Model $model) {
            if (tenancy()->initialized && empty($model->tenant_id)) {
                $model->tenant_id = tenant('id');
            }
        });

        // Global scope — all queries automatically filtered by tenant
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (tenancy()->initialized) {
                $builder->where(
                    $builder->getModel()->getTable() . '.tenant_id',
                    tenant('id')
                );
            }
        });
    }

    /**
     * Escape hatch — query across all tenants (super-admin use only).
     */
    public function scopeAllTenants(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tenant');
    }
}