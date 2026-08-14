<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\AdmitCardTemplate;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ExamSession;
use App\Models\ExamHall;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\AdmitCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Admit cards on V2 (audit gap G11) — the last thing V1 could do and V2 could not.
 *
 * Not a small gap: a school in Nepal cannot run an exam without them, because a
 * student is not let into the hall without one.
 *
 * The V1 builder and print view are reused unchanged; only the routine behind
 * the card comes from V2 exam sessions now. So what is tested here is the
 * seam — that the routine arrives in the shape the print view already reads,
 * and that a card is never printed without a routine to put on it.
 */
class AssessmentAdmitCardTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private AssessmentSubject $maths;
    private int $classId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '10', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Maths',
            'theory_full_marks' => 100, 'theory_pass_marks' => 35,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->assessment = Assessment::create([
            'name' => 'Annual 2082', 'status' => AssessmentStatus::Draft->value,
        ]);
        AssessmentScope::create([
            'assessment_id' => $this->assessment->id, 'class_id' => $this->classId,
        ]);
        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => $subjectId, 'full_marks' => 100,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function template(array $overrides = []): AdmitCardTemplate
    {
        return AdmitCardTemplate::create(array_merge([
            'name' => 'Standard Admit Card', 'style' => 'classic',
            'accent_color' => '#1d4ed8', 'page_layout' => 'a4_portrait',
            'cards_per_page' => 2,
            'top_space' => 20, 'bottom_space' => 20, 'left_space' => 20, 'right_space' => 20,
            'show_photo' => true, 'photo_style' => 'square', 'photo_size' => 80,
            'show_roll_no' => true, 'show_symbol_no' => true, 'show_section' => true,
            'show_room' => true, 'show_schedule' => true,
            'header_content' => '<div>{{school_name}}</div>',
            'instructions' => "1. Bring this admit card.\n2. Arrive 15 minutes early.",
            'signature_label' => 'Principal',
            'is_default' => true, 'status' => true, 'created_by' => $this->admin->id,
        ], $overrides));
    }

    private function student(string $name = 'Sita', int $roll = 1): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => $name, 'last_name' => 'Rai',
            'class_id' => $this->classId, 'roll_number' => $roll,
            'admission_number' => 'ADM-'.$roll,
        ]);
    }

    private function makeSession(?ExamHall $hall = null): ExamSession
    {
        return ExamSession::create([
            'assessment_id'         => $this->assessment->id,
            'assessment_subject_id' => $this->maths->id,
            'session_date'          => now()->addWeek()->toDateString(),
            'starts_at'             => '10:00:00',
            'ends_at'               => '13:00:00',
            'exam_hall_id'          => $hall?->id,
        ]);
    }

    private function url(array $query = []): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/admit-card')
            .($query ? '?'.http_build_query($query) : '');
    }

    // ── The card ─────────────────────────────────────────────────────────────

    public function test_an_admit_card_prints_with_the_routine_on_it(): void
    {
        $this->template();
        $this->student();
        $this->makeSession(ExamHall::create(['hall_no' => 'Hall A', 'no_of_seats' => 40, 'status' => 1]));

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Sita')
            ->assertSee('Maths')          // the paper, from the V2 session
            ->assertSee('Hall A');        // the room
    }

    public function test_one_card_per_student(): void
    {
        $this->template();
        $this->student('Sita', 1);
        $this->student('Hari', 2);
        $this->makeSession();

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Sita')
            ->assertSee('Hari');
    }

    public function test_the_schools_own_instructions_appear(): void
    {
        $this->template(['instructions' => "1. No mobile phones.\n2. Bring your own pen."]);
        $this->student();
        $this->makeSession();

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('No mobile phones');
    }

    // ── The rule that matters ────────────────────────────────────────────────

    public function test_a_card_is_refused_when_there_is_no_routine(): void
    {
        // An admit card without a routine tells a student to turn up on no
        // particular day. Refusing is the only honest answer.
        $this->template();
        $this->student();

        $this->actingAs($this->admin)->get($this->url())
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Build the exam routine first'));
    }

    public function test_no_design_says_so_rather_than_failing(): void
    {
        $this->student();
        $this->makeSession();

        $this->actingAs($this->admin)->get($this->url())
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No admit card design'));
    }

    public function test_no_students_says_so(): void
    {
        $this->template();
        $this->makeSession();

        $this->actingAs($this->admin)->get($this->url())
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No students to print for'));
    }

    // ── Filters ──────────────────────────────────────────────────────────────

    public function test_cards_can_be_narrowed_to_one_section(): void
    {
        $this->template();
        $this->makeSession();

        $sectionA = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $sita = $this->student('Sita', 1);
        $sita->forceFill(['section_id' => $sectionA])->save();
        $this->student('Hari', 2);   // no section

        $this->actingAs($this->admin)->get($this->url(['section' => $sectionA]))
            ->assertOk()
            ->assertSee('Sita')
            ->assertDontSee('Hari');
    }

    // ── Guards ───────────────────────────────────────────────────────────────

    public function test_printing_is_audited(): void
    {
        // A school must be able to answer "when were these issued, and by whom".
        $this->template();
        $this->student();
        $this->makeSession();

        $this->actingAs($this->admin)->get($this->url())->assertOk();

        $this->assertDatabaseHas('assessment_audits', [
            'assessment_id' => $this->assessment->id,
            'entity_type'   => 'admit_card',
        ]);
    }

    public function test_staff_without_exam_permission_cannot_print(): void
    {
        $this->template();
        $this->student();
        $this->makeSession();

        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)->get($this->url());
        $this->assertContains($response->status(), [403, 302]);
    }

    public function test_another_school_cannot_print_these_cards(): void
    {
        $this->template();
        $this->student();
        $this->makeSession();

        $beta = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/'.$this->assessment->id.'/admit-card'));

        $this->assertContains($response->status(), [403, 404, 302]);
    }

    // ── The service ──────────────────────────────────────────────────────────

    public function test_the_routine_is_shaped_for_the_existing_print_view(): void
    {
        // The V1 view reads exam_date / start_time / room_number / subject->name.
        // Renaming those would mean rewriting a working view for no gain.
        $this->template();
        $this->student();
        $this->makeSession(ExamHall::create(['hall_no' => 'Hall B', 'no_of_seats' => 30, 'status' => 1]));

        $row = app(AdmitCardService::class)->build($this->assessment)['schedule']->first();

        $this->assertNotNull($row->exam_date);
        $this->assertSame('10:00:00', $row->start_time);
        $this->assertSame('Hall B', $row->room_number);
        $this->assertSame('Maths', $row->subject->name);
    }
}
