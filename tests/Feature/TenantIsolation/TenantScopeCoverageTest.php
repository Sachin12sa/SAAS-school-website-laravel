<?php

namespace Tests\Feature\TenantIsolation;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Architectural guard: every Eloquent model whose table has a tenant_id
 * column MUST use HasTenantScope. This catches the dangerous future
 * mistake — adding a tenant-scoped model and forgetting the trait,
 * which would silently leak data across schools.
 */
class TenantScopeCoverageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Models with a tenant_id column that are intentionally NOT scoped.
     * Every entry needs a reason — these are queried from the central
     * (super admin) panel where tenancy is never initialized, and their
     * tenant-facing access goes through explicit where('tenant_id') filters.
     */
    private const ALLOWED_UNSCOPED = [
        \App\Models\Tenant::class,            // the tenant registry itself ('id' is the tenant key)
        \App\Models\ImpersonationLog::class,  // central audit trail, written outside tenant context
        \App\Models\ImpersonationRequest::class, // central support queue
        \App\Models\SchoolRegistration::class, // central signup queue — rows exist before the tenant does
        \App\Models\PayrollTaxConfig::class,  // tenant-or-global design: NULL tenant_id = platform default slabs;
                                              // controller/service filter explicitly (see PayrollTaxConfigController)
    ];

    public function test_every_model_with_tenant_id_column_uses_has_tenant_scope(): void
    {
        $missing = [];

        foreach ($this->appModels() as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Model::class)) {
                continue;
            }

            if (in_array($class, self::ALLOWED_UNSCOPED, true)) {
                continue;
            }

            $model = $reflection->newInstanceWithoutConstructor();
            $table = $model->getTable();

            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            if (! in_array(HasTenantScope::class, class_uses_recursive($class), true)) {
                $missing[] = "{$class} (table: {$table})";
            }
        }

        $this->assertSame(
            [],
            $missing,
            "These models have a tenant_id column but do NOT use HasTenantScope —\n".
            "queries on them will leak data across schools:\n - ".implode("\n - ", $missing)
        );
    }

    /** @return list<class-string> */
    private function appModels(): array
    {
        $classes = [];

        foreach (Finder::create()->files()->name('*.php')->in(app_path('Models')) as $file) {
            $relative = trim(str_replace([app_path(), '.php', '/'], ['', '', '\\'], $file->getRealPath()), '\\');
            $class = 'App\\'.$relative;

            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
