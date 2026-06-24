<?php

namespace Tests\Feature\Finance;

use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\LateFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Money path: late fees are added as a single `late_fee` invoice line on the
 * canonical fee_invoices_v2 system, flowing into the balance (net_amount -
 * paid_amount) — opt-in, idempotent, and never touching paid/future invoices.
 */
class LateFeeServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;
    private int $classId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant  = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->student = $this->createTenantUser($this->tenant, ['user_type' => 3]);

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '5', 'status' => 0, 'is_delete' => 0,
            'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function policy(string $mode, float $amount, int $grace = 0, float $max = 0): void
    {
        SiteSetting::set('late_fee_enabled', 'true');
        SiteSetting::set('late_fee_mode', $mode);
        SiteSetting::set('late_fee_amount', (string) $amount);
        SiteSetting::set('late_fee_grace_days', (string) $grace);
        SiteSetting::set('late_fee_max', (string) $max);
    }

    private function invoice(float $base, int $daysAgo, string $status = 'published', float $paid = 0): Invoice
    {
        $inv = Invoice::create([
            'invoice_no'          => 'INV-' . uniqid(),
            'student_id'          => $this->student->id,
            'class_id'            => $this->classId,
            'academic_session_id' => 1,
            'status'              => $status,
            'subtotal'            => $base,
            'discount_total'      => 0,
            'net_amount'          => $base,
            'paid_amount'         => $paid,
            'balance'             => round($base - $paid, 2),
            'due_date'            => now()->subDays($daysAgo)->toDateString(),
        ]);

        InvoiceLine::create([
            'fee_invoice_id' => $inv->id, 'description' => 'Tuition', 'quantity' => 1,
            'unit_amount' => $base, 'discount_amount' => 0, 'net_amount' => $base,
            'line_type' => 'regular', 'sort_order' => 1,
        ]);

        return $inv;
    }

    private function apply(): array
    {
        return app(LateFeeService::class)->applyForCurrentTenant();
    }

    private function lateLine(Invoice $inv): ?InvoiceLine
    {
        return InvoiceLine::where('fee_invoice_id', $inv->id)->where('line_type', 'late_fee')->first();
    }

    public function test_flat_fee_is_added_to_balance(): void
    {
        $this->policy('flat', 100);
        $inv = $this->invoice(1000, 5);

        $this->apply();

        $this->assertEqualsWithDelta(100.0, (float) $this->lateLine($inv)->net_amount, 0.01);
        $this->assertEqualsWithDelta(1100.0, (float) $inv->refresh()->balance, 0.01);
        $this->assertEqualsWithDelta(1100.0, (float) $inv->net_amount, 0.01);
    }

    public function test_percent_mode_charges_percent_of_base(): void
    {
        $this->policy('percent', 10); // 10% of 1000 = 100
        $inv = $this->invoice(1000, 5);

        $this->apply();

        $this->assertEqualsWithDelta(100.0, (float) $this->lateLine($inv)->net_amount, 0.01);
    }

    public function test_per_day_mode_scales_with_days_overdue(): void
    {
        $this->policy('per_day', 10); // 10/day x 5 days = 50
        $inv = $this->invoice(1000, 5);

        $this->apply();

        $this->assertEqualsWithDelta(50.0, (float) $this->lateLine($inv)->net_amount, 0.01);
    }

    public function test_grace_period_blocks_recent_overdue(): void
    {
        $this->policy('flat', 100, grace: 10); // due 5 days ago, within 10-day grace
        $inv = $this->invoice(1000, 5);

        $this->apply();

        $this->assertNull($this->lateLine($inv));
        $this->assertEqualsWithDelta(1000.0, (float) $inv->refresh()->balance, 0.01);
    }

    public function test_cap_limits_the_fee(): void
    {
        $this->policy('per_day', 10, grace: 0, max: 200); // 10 x 100 = 1000, capped at 200
        $inv = $this->invoice(1000, 100);

        $this->apply();

        $this->assertEqualsWithDelta(200.0, (float) $this->lateLine($inv)->net_amount, 0.01);
    }

    public function test_is_idempotent_no_double_charge(): void
    {
        $this->policy('flat', 100);
        $inv = $this->invoice(1000, 5);

        $this->apply();
        $this->apply(); // second pass must NOT add another fee

        $this->assertSame(1, InvoiceLine::where('fee_invoice_id', $inv->id)->where('line_type', 'late_fee')->count());
        $this->assertEqualsWithDelta(1100.0, (float) $inv->refresh()->balance, 0.01);
    }

    public function test_disabled_is_a_noop(): void
    {
        SiteSetting::set('late_fee_enabled', 'false');
        SiteSetting::set('late_fee_mode', 'flat');
        SiteSetting::set('late_fee_amount', '100');
        $inv = $this->invoice(1000, 5);

        $out = $this->apply();

        $this->assertTrue($out['disabled'] ?? false);
        $this->assertNull($this->lateLine($inv));
    }

    public function test_paid_and_future_invoices_are_untouched(): void
    {
        $this->policy('flat', 100);
        $paid   = $this->invoice(1000, 5, status: 'paid', paid: 1000);
        $future = $this->invoice(1000, -5); // due 5 days in the FUTURE

        $this->apply();

        $this->assertNull($this->lateLine($paid));
        $this->assertNull($this->lateLine($future));
    }
}
