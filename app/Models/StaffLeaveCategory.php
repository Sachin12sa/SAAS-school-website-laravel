<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffLeaveCategory extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'designation_id', 'name', 'role', 'days', 'status'];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Recommended general leave categories — a one-click starter set that applies
     * to ALL staff (designation_id = null), with sensible default day allowances.
     * Fully editable afterwards (change days, or add a designation-specific copy).
     */
    public const DEFAULTS = [
        ['name' => 'Sick Leave',          'days' => 12],
        ['name' => 'Casual Leave',        'days' => 12],
        ['name' => 'Annual / Home Leave', 'days' => 15],
        ['name' => 'Maternity Leave',     'days' => 98],
        ['name' => 'Paternity Leave',     'days' => 15],
        ['name' => 'Bereavement Leave',   'days' => 5],
        ['name' => 'Unpaid Leave',        'days' => 0],
    ];

    /**
     * Idempotently create the recommended general (all-staff) categories for a
     * tenant. Skips any global category whose name already exists. Returns count.
     */
    public static function createDefaults(string $tenantId): int
    {
        $created = 0;

        foreach (self::DEFAULTS as $d) {
            $exists = static::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereNull('designation_id')
                ->where('name', $d['name'])
                ->exists();

            if ($exists) {
                continue;
            }

            static::create([
                'tenant_id'      => $tenantId,
                'designation_id' => null,
                'name'           => $d['name'],
                'role'           => 'All Staff',
                'days'           => $d['days'],
                'status'         => true,
            ]);

            $created++;
        }

        return $created;
    }
}
