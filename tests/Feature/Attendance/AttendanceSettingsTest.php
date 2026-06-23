<?php

namespace Tests\Feature\Attendance;

use App\Events\StudentMarkedAbsent;
use App\Listeners\NotifyParentOnAbsence;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\StudentAbsentNotification;
use App\Services\Attendance\AttendancePolicy;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * School Settings → Attendance, end to end:
 *   - cutoff_time + late_threshold_min drive Present vs Late (AttendancePolicy)
 *   - notify_parents gates the absence alert (NotifyParentOnAbsence)
 *   - notify_channel selects the external channel (StudentAbsentNotification::via)
 */
class AttendanceSettingsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        // Pure policy/listener assertions — keep tenancy initialized throughout
        // so SiteSetting reads/writes resolve to this tenant.
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function student(): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 3,
            'email'     => 'pupil@alpha.test',
        ]);
    }

    // ── cutoff_time + late_threshold_min ──────────────────────────────────────

    public function test_check_in_within_cutoff_plus_grace_is_present_else_late(): void
    {
        SiteSetting::set('attendance_cutoff_time', '10:00');
        SiteSetting::set('attendance_late_threshold_min', '15');
        $policy = new AttendancePolicy();

        $this->assertSame(AttendancePolicy::PRESENT, $policy->statusForCheckIn(Carbon::parse('2026-06-23 09:55')));
        $this->assertSame(AttendancePolicy::PRESENT, $policy->statusForCheckIn(Carbon::parse('2026-06-23 10:15')));
        $this->assertSame(AttendancePolicy::LATE,    $policy->statusForCheckIn(Carbon::parse('2026-06-23 10:16')));
    }

    public function test_unconfigured_cutoff_treats_everyone_as_present(): void
    {
        $policy = new AttendancePolicy();

        $this->assertNull($policy->cutoffTime());
        $this->assertNull($policy->cutoffSummary());
        $this->assertSame(AttendancePolicy::PRESENT, $policy->statusForCheckIn(Carbon::parse('2026-06-23 23:59')));
    }

    // ── notify_parents ────────────────────────────────────────────────────────

    public function test_absence_alert_is_suppressed_when_notify_parents_off(): void
    {
        Notification::fake();
        SiteSetting::set('attendance_notify_parents', 'false');

        (new NotifyParentOnAbsence())->handle(
            new StudentMarkedAbsent($this->student(), '2026-06-23', null)
        );

        Notification::assertNothingSent();
    }

    public function test_absence_alert_is_sent_when_notify_parents_on(): void
    {
        Notification::fake();
        SiteSetting::set('attendance_notify_parents', 'true');
        $student = $this->student();

        (new NotifyParentOnAbsence())->handle(
            new StudentMarkedAbsent($student, '2026-06-23', null)
        );

        Notification::assertSentTo($student, StudentAbsentNotification::class);
    }

    // ── notify_channel ──────────────────────────────────────────────────────────

    public function test_notify_channel_controls_whether_mail_is_used(): void
    {
        $student = $this->student();
        $notification = new StudentAbsentNotification($student, '2026-06-23', null);

        SiteSetting::set('attendance_notify_channel', 'none');
        $this->assertNotContains('mail', $notification->via($student));
        $this->assertContains('database', $notification->via($student));
        $this->assertContains('fcm', $notification->via($student));

        SiteSetting::set('attendance_notify_channel', 'email');
        $this->assertContains('mail', $notification->via($student));

        SiteSetting::set('attendance_notify_channel', 'both');
        $this->assertContains('mail', $notification->via($student));
    }
}
