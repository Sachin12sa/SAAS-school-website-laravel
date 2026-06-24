<?php

namespace Tests\Feature\SmartTriggers;

use App\Models\SmartTrigger;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Built-in "recommended" Smart Triggers: a school can load a sensible default set
 * with one click (and new schools get them seeded). All active + fully editable.
 */
class SmartTriggerDefaultsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_create_defaults_seeds_one_active_trigger_per_type(): void
    {
        $count = SmartTrigger::createDefaults((string) $this->tenant->id, $this->admin->id);

        $this->assertSame(6, $count);
        $this->assertSame(6, SmartTrigger::where('is_active', true)->count());

        // A conditional type stores its threshold…
        $absence = SmartTrigger::where('name', 'Absence Follow-up')->first();
        $this->assertSame('absence_streak', $absence->trigger_type);
        $this->assertSame(3, $absence->conditions['consecutive_days'] ?? null);

        // …and the condition-less birthday type stores empty conditions (no crash).
        $birthday = SmartTrigger::where('name', 'Birthday Wishes')->first();
        $this->assertSame('birthday', $birthday->trigger_type);
        $this->assertSame([], $birthday->conditions);
    }

    public function test_create_defaults_is_idempotent(): void
    {
        SmartTrigger::createDefaults((string) $this->tenant->id);
        $second = SmartTrigger::createDefaults((string) $this->tenant->id);

        $this->assertSame(0, $second);
        $this->assertSame(6, SmartTrigger::count());
    }

    public function test_load_defaults_button_seeds_over_http(): void
    {
        TenantFeature::create([
            'tenant_id' => $this->tenant->id, 'feature' => 'smart_triggers', 'expires_at' => null,
        ]);
        tenancy()->end();

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/smart-triggers/load-defaults'))
            ->assertRedirect();

        $this->assertSame(6, DB::table('smart_triggers')->where('tenant_id', $this->tenant->id)->count());
    }
}
