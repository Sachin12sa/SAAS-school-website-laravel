<?php

namespace Tests\Feature\Calendar;

use App\Helpers\NepaliCalendar;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * School Settings → System → calendar_system controls how dates DISPLAY:
 * 'bs' (default) Bikram Sambat, 'ad' Gregorian, 'both' B.S. (A.D.).
 * Routes through NepaliCalendar::display(), used by bs_date()/@bsDate.
 */
class CalendarSystemTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private string $ad = '2024-06-23';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_defaults_to_bikram_sambat(): void
    {
        $this->assertSame('bs', NepaliCalendar::displaySystem());
        // display() with no setting === the pure B.S. formatter.
        $this->assertSame(
            NepaliCalendar::format($this->ad, 'd M Y'),
            NepaliCalendar::display($this->ad, 'd M Y')
        );
    }

    public function test_ad_mode_shows_gregorian(): void
    {
        SiteSetting::set('calendar_system', 'ad');

        $this->assertSame('2024-06-23', NepaliCalendar::display($this->ad, 'Y-m-d'));
        $this->assertSame('23 Jun 2024', NepaliCalendar::display($this->ad, 'd M Y'));
        $this->assertSame('2024', NepaliCalendar::display($this->ad, 'Y'));
    }

    public function test_both_mode_shows_bs_with_ad_in_parentheses(): void
    {
        SiteSetting::set('calendar_system', 'both');

        $out = NepaliCalendar::display($this->ad, 'Y-m-d');
        $this->assertStringContainsString(NepaliCalendar::format($this->ad, 'Y-m-d'), $out);
        $this->assertStringContainsString('(2024-06-23)', $out);
    }

    public function test_format_ad_mirrors_tokens_and_handles_empty(): void
    {
        $this->assertSame('23 Jun 2024 A.D.', NepaliCalendar::formatAd($this->ad, 'd M Y BS'));
        $this->assertSame('—', NepaliCalendar::formatAd(null));
    }

    public function test_invalid_setting_falls_back_to_bs(): void
    {
        SiteSetting::set('calendar_system', 'nonsense');
        $this->assertSame('bs', NepaliCalendar::displaySystem());
    }
}
