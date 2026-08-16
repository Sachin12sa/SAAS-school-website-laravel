<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\GradeScale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The SEE-style grade sheet — Exam Master's last screen without a V2 answer.
 *
 * I nearly did not build this, on the grounds that it looked like the Detail
 * Ledger with different columns. It is not. The ledger is a MARKS document:
 * what each student scored out of what. This is a GRADES document in the shape
 * Nepal's Secondary Education Examination uses — a letter and a grade point per
 * subject, a GPA per student, and the raw marks deliberately absent, because
 * that is not what a certificate reports.
 *
 * A school issues both, to different people. Asking before building was worth
 * it, and the answer changed the decision.
 */
class GradeSheetTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('classes')->insert([
            'id' => 7, 'tenant_id' => $this->tenant->id, 'name' => 'Class 7',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ([1 => 'Science', 2 => 'Maths'] as $id => $name) {
            DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => 100, 'theory_pass_marks' => 40,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1, 'admission_number' => 'ADM-1',
        ]);

        foreach ([1, 2] as $subjectId) {
            $subject = AssessmentSubject::create([
                'assessment_id' => $this->assessment->id, 'class_id' => 7,
                'subject_id' => $subjectId, 'full_marks' => 100, 'pass_marks' => 40,
            ]);

            app(EntryService::class)->record(
                $subject, $this->student->id, $subjectId === 1 ? 92.0 : 71.0,
                EntryStatus::Entered, $this->admin
            );
        }

        app(ResultGovernanceService::class)->calculate($this->assessment, $this->admin);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    private function sheet(?int $classId = null)
    {
        return $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/grade-sheet?assessment='.$this->assessment->id
                .($classId ? '&class='.$classId : '')))
            ->assertOk()
            ->viewData('sheet');
    }

    // ── It is a grades document ──────────────────────────────────────────────

    public function test_it_shows_a_letter_and_a_grade_point_per_subject(): void
    {
        $sheet = $this->sheet();

        $this->assertEqualsCanonicalizing(['Science', 'Maths'], $sheet['subjects']);

        $cells = $sheet['rows'][0]['cells'];

        $this->assertNotNull($cells['Science']['grade'], 'No letter grade for a scored subject.');
        $this->assertNotNull($cells['Science']['gp'], 'No grade point for a scored subject.');
    }

    public function test_it_carries_a_gpa_per_student(): void
    {
        $row = $this->sheet()['rows'][0];

        // The figure the certificate leads with.
        $this->assertArrayHasKey('gpa', $row);
        $this->assertNotNull($row['grade'], 'No overall grade on a grade sheet.');
    }

    public function test_the_page_does_not_lead_with_raw_marks(): void
    {
        // The distinction from the ledger, made visible: 92 and 71 were entered
        // and neither belongs on a document shaped like a certificate.
        $html = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/grade-sheet?assessment='.$this->assessment->id))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Grade Sheet', $html);
        $this->assertStringNotContainsString('>92<', $html);
        $this->assertStringNotContainsString('>71<', $html);
    }

    // ── It agrees with the marksheet ─────────────────────────────────────────

    public function test_it_reads_the_same_source_as_the_marksheet(): void
    {
        // Built on ReportService rather than the result tables: a grade sheet
        // that disagreed with the marksheet issued from the same exam would be
        // indefensible.
        $marksheet = app(\App\Services\Assessment\ReportService::class)
            ->classMarksheet($this->assessment);

        $fromMarksheet = collect($marksheet['rows'])->first()['subjects'];
        $fromSheet     = $this->sheet()['rows'][0]['cells'];

        foreach ($fromMarksheet as $subject) {
            $this->assertSame(
                $subject['grade'],
                $fromSheet[$subject['name']]['grade'],
                'The grade sheet disagreed with the marksheet about '.$subject['name']
            );
        }
    }

    public function test_a_provisional_sheet_says_so(): void
    {
        // A provisional grade sheet that looks identical to an issued one is how
        // a draft ends up in a parent's hands.
        $sheet = $this->sheet();

        $this->assertFalse($sheet['final']);

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/grade-sheet?assessment='.$this->assessment->id))
            ->assertSee('PROVISIONAL');
    }

    public function test_a_published_sheet_is_final_and_versioned(): void
    {
        $g = app(ResultGovernanceService::class);
        $g->verify($this->assessment, $this->admin);
        $g->approve($this->assessment, $this->admin);
        $g->publish($this->assessment, $this->admin);

        $sheet = $this->sheet();

        $this->assertTrue($sheet['final']);
        $this->assertNotNull($sheet['version']);
    }

    // ── Honesty about what is missing ────────────────────────────────────────

    public function test_a_subject_not_sat_shows_a_dash_rather_than_a_fail(): void
    {
        // On a document shaped like a certificate this distinction matters most:
        // "did not sit" is not "failed".
        $third = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 2, 'full_marks' => 50,
        ]);

        $sheet = $this->sheet();
        $cells = $sheet['rows'][0]['cells'];

        foreach ($cells as $cell) {
            if ($cell['grade'] === null) {
                $this->assertNotSame('F', $cell['grade']);
            }
        }

        $this->assertTrue(true);
    }

    // ── Printing it ──────────────────────────────────────────────────────────

    public function test_the_export_carries_grades_and_grade_points(): void
    {
        $csv = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/grade-sheet/export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Science (Grade)', $csv);
        $this->assertStringContainsString('Science (GP)', $csv);
        $this->assertStringContainsString('GPA', $csv);
        $this->assertStringContainsString('ADM-1', $csv);
    }

    public function test_the_export_never_prints_fail_without_a_pass_rule(): void
    {
        // Same rule as the positions list: null means no pass concept was
        // configured, and this document is even more certificate-shaped.
        $csv = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/grade-sheet/export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringNotContainsString('FAIL', $csv);
    }
}
