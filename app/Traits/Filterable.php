<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Add to any SMS model to get standard request-based filters.
 *
 * Usage in model static method:
 *   return static::query()->applyFilters()->paginate(10);
 *
 * Reads from request: name, email, mobile_number, class_id,
 *                     section_id, session_id, status, date
 */
trait Filterable
{
    public function scopeApplyFilters(Builder $query): Builder
    {
        $table = $this->getTable();

        if (request('name')) {
            $query->where("{$table}.name", 'like', '%'.request('name').'%');
        }
        if (request('email')) {
            $query->where("{$table}.email", 'like', '%'.request('email').'%');
        }
        if (request('mobile_number')) {
            $query->where("{$table}.mobile_number", 'like', '%'.request('mobile_number').'%');
        }
        if (request('class_id')) {
            $query->where("{$table}.class_id", request('class_id'));
        }
        if (request('section_id')) {
            $query->where("{$table}.section_id", request('section_id'));
        }
        if (request('session_id')) {
            $query->where("{$table}.session_id", request('session_id'));
        }
        if (request('status') !== null && request('status') !== '') {
            $query->where("{$table}.status", request('status'));
        }
        if (request('date')) {
            $query->whereDate("{$table}.created_at", request('date'));
        }

        return $query;
    }
}