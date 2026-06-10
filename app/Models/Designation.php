<?php

namespace App\Models;

use App\Support\StaffRoleCatalog;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function employees()
    {
        return $this->hasMany(User::class, 'designation_id');
    }

    // ── Built-in roles ──────────────────────────────────────────────────────

    /** The built-in role code this designation maps to (null = custom role). */
    public function roleCode(): ?string
    {
        return StaffRoleCatalog::codeForName($this->name);
    }

    /** True when this designation is one of the system's built-in roles. */
    public function isBuiltIn(): bool
    {
        return $this->roleCode() !== null;
    }

    /** True when this role grants mobile-app access. */
    public function hasMobileAccess(): bool
    {
        return in_array('mobile_app_login', (array) ($this->permissions ?? []), true);
    }

    /**
     * Create any missing built-in roles for a tenant. Idempotent: a role is
     * skipped when a designation already maps to it (including name variants
     * like "Principle"), so admin-renamed roles are never duplicated and
     * existing permissions are never overwritten. Returns the number created.
     */
    public static function seedDefaults(?string $tenantId = null): int
    {
        $tenantId ??= (tenancy()->initialized ? tenant('id') : null);

        if (! $tenantId) {
            return 0;
        }

        $existing = static::where('tenant_id', $tenantId)->get();

        // A built-in role counts as "present" if a designation already maps to
        // its code (incl. name variants like "Principle") OR carries its exact
        // catalog name (covers catch-all roles like "Other Staff" that don't map
        // back through codeForName). This keeps seeding fully idempotent.
        $existingCodes = $existing->map(fn ($d) => StaffRoleCatalog::codeForName($d->name))->filter()->unique()->all();
        $existingNames = $existing->map(fn ($d) => strtolower(trim((string) $d->name)))->all();

        $created = 0;

        foreach (StaffRoleCatalog::roles() as $code => $role) {
            if (in_array($code, $existingCodes, true)
                || in_array(strtolower(trim($role['name'])), $existingNames, true)) {
                continue;
            }

            static::create([
                'tenant_id'   => $tenantId,
                'name'        => $role['name'],
                'permissions' => $role['permissions'],
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Seed built-in roles once per tenant (first time the staff area is opened).
     * Gated by a SiteSetting flag so an admin who later deletes a built-in role
     * doesn't have it silently re-created on every page load.
     */
    public static function ensureDefaultsSeeded(?string $tenantId = null): int
    {
        if (! tenancy()->initialized) {
            return 0;
        }

        if (SiteSetting::get('staff_roles_seeded') === '1') {
            return 0;
        }

        $created = static::seedDefaults($tenantId ?? tenant('id'));
        SiteSetting::set('staff_roles_seeded', '1');

        return $created;
    }

    public function hasPermission(string $key): bool
    {
        $permissions = $this->permissions ?? [];

        if (! is_array($permissions)) {
            return false;
        }

        if (! array_key_exists($key, \App\Support\PermissionList::all())) {
            return false;
        }

        return array_is_list($permissions)
            ? in_array($key, $permissions, true)
            : (bool) ($permissions[$key] ?? false);
    }
}
