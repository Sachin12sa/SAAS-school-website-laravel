<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps the dashboard data array returned per role.
 * The $resource is expected to be an array (not a model).
 */
class DashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Resource is already a plain array — pass through as-is.
        // Individual items inside are already shaped by their own resources.
        return is_array($this->resource) ? $this->resource : $this->resource->toArray();
    }
}
