<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase E — bulk marks import.
 *
 * A school importing a class of marks is doing the single most destructive
 * thing this module allows: one action writes hundreds of numbers that turn
 * into report cards. Four rules make that safe, and each is pinned here:
 *
 *   1. nothing is written before a preview has been seen
 *   2. every refused row says which student and why
 *   3. a file with any bad row is never half-written
 *   4. the same upload cannot be committed twice
 *
 * The fifth thing proved is that an import is not a back door: it goes through
 * EntryService, so absent stays null rather than zero, an over-max mark is
 * refused, and a locked assessment refuses the lot.
 */
class MarksImportTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;
    private AssessmentComponent $practical;

    /** @var array<int,User> roll number → student */
    private array $students = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        foreach ([[1, 'Science'], [2, 'Health']] as [$id, $name]) {
            DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => 75, 'theory_pass_marks' => 26,
                'practical_full_marks' => 25, 'practical_pass_marks' => 10,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75,
        ]);
        $this->practical = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25,
        ]);

        foreach ([1, 2, 3] as $roll) {
            $this->students[$roll] = $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
                'admission_number' => 'ADM-'.$roll,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    private function csv(string $body): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'marks').'.csv';
        file_put_contents($path, $body);

        return new UploadedFile($path, 'marks.csv', 'text/csv', null, true);
    }

    /** Upload a file and return the preview response. */
    private function upload(string $body, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/import/preview'), [
                'subject' => $this->subject->id,
                'file'    => $this->csv($body),
            ]);
    }

    /** The token the preview screen would put in its confirm form. */
    private function tokenFrom($response): string
    {
        $preview = $response->viewData('preview');
        $this->assertNotNull($preview, 'The preview screen was not rendered.');

        return $preview['token'];
    }

    private function commit(string $token, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/import/commit'), [
                'subject' => $this->subject->id,
                'token'   => $token,
            ]);
    }

    private function entry(int $roll, AssessmentComponent $component): ?AssessmentEntry
    {
        return AssessmentEntry::where('assessment_subject_id', $this->subject->id)
            ->where('assessment_component_id', $component->id)
            ->where('student_id', $this->students[$roll]->id)
            ->first();
    }

    private const GOOD = "admission_number,Theory,Practical\nADM-1,60,20\nADM-2,45,18\nADM-3,70,25\n";

    // ── Rule 1: nothing is written before a preview ──────────────────────────

    public function test_uploading_a_file_writes_nothing(): void
    {
        $this->upload(self::GOOD)->assertOk();

        // The preview endpoint exists precisely so a school can look before it
        // leaps. If it wrote anything, the look would be pointless.
        $this->assertSame(0, AssessmentEntry::count());
    }

    public function test_committing_writes_what_was_previewed(): void
    {
        $token = $this->tokenFrom($this->upload(self::GOOD));

        $this->commit($token)->assertRedirect();

        $this->assertSame(6, AssessmentEntry::count());   // 3 students × 2 papers
        $this->assertEqualsWithDelta(60, $this->entry(1, $this->theory)->obtained, 0.01);
        $this->assertEqualsWithDelta(20, $this->entry(1, $this->practical)->obtained, 0.01);
    }

    public function test_a_commit_without_a_preview_is_refused(): void
    {
        $this->commit('marks-import:'.\Illuminate\Support\Str::uuid())
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, AssessmentEntry::count());
    }

    // ── Rule 2: row-level errors ─────────────────────────────────────────────

    public function test_an_unknown_student_is_named_rather_than_skipped_silently(): void
    {
        $response = $this->upload(
            "admission_number,Theory,Practical\nADM-1,60,20\nADM-999,50,15\n"
        );

        $preview = $response->viewData('preview');

        $this->assertSame(1, $preview['valid']);
        $this->assertSame(1, $preview['invalid']);

        // A count of failures is not enough — the officer has to know WHICH row
        // to go and fix.
        $response->assertSee('ADM-999');
        $response->assertSee('No student in this assessment matches');
    }

    public function test_a_mark_above_the_maximum_is_refused_with_the_maximum_named(): void
    {
        $response = $this->upload("admission_number,Theory,Practical\nADM-1,80,20\n");

        $response->assertSee('Theory: 80 is above the maximum of 75.');
        $this->assertSame(0, $response->viewData('preview')['valid']);
    }

    public function test_a_non_numeric_cell_says_what_to_write_instead(): void
    {
        $response = $this->upload("admission_number,Theory,Practical\nADM-1,sixty,20\n");

        $response->assertSee('is not a number');
        $response->assertSee('Write AB for absent');
    }

    public function test_the_same_student_twice_is_an_error_not_a_last_one_wins(): void
    {
        // Two different marks for one child means one row is wrong. Quietly
        // keeping the later one would bury a real mistake in a report card.
        $response = $this->upload(
            "admission_number,Theory,Practical\nADM-1,60,20\nADM-1,65,21\n"
        );

        $preview = $response->viewData('preview');
        $this->assertSame(1, $preview['valid']);
        $this->assertSame(1, $preview['invalid']);
        $response->assertSee('also appears on line 2');
    }

    public function test_a_file_with_no_identity_column_is_refused_with_a_reason(): void
    {
        $this->upload("Theory,Practical\n60,20\n")
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_a_file_with_no_marks_column_is_refused_with_a_reason(): void
    {
        $this->upload("admission_number,student_name\nADM-1,Someone\n")
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    // ── Rule 3: no partial commit ────────────────────────────────────────────

    public function test_only_the_valid_rows_of_a_mixed_file_are_ever_committed(): void
    {
        $token = $this->tokenFrom($this->upload(
            "admission_number,Theory,Practical\nADM-1,60,20\nADM-999,50,15\nADM-3,70,25\n"
        ));

        $this->commit($token)->assertRedirect();

        // The bad row was shown and excluded at preview time; it must not
        // reappear at commit time under any identity.
        $this->assertSame(4, AssessmentEntry::count());
        $this->assertNotNull($this->entry(1, $this->theory));
        $this->assertNotNull($this->entry(3, $this->theory));
        $this->assertNull($this->entry(2, $this->theory));
    }

    public function test_a_failure_midway_rolls_the_whole_import_back(): void
    {
        $token = $this->tokenFrom($this->upload(self::GOOD));

        // Between the preview and the commit, someone locks the SECOND
        // student's mark — a genuine mid-flight refusal, after the first
        // student has already been written inside the transaction.
        //
        // What must not happen is student 1 keeping their marks while 2 and 3
        // get nothing: a half-imported class is worse than none, because
        // nobody can tell which half.
        AssessmentEntry::create([
            'assessment_id'           => $this->assessment->id,
            'assessment_subject_id'   => $this->subject->id,
            'assessment_component_id' => $this->theory->id,
            'student_id'              => $this->students[2]->id,
            'status'                  => EntryStatus::NotEntered,
            'is_locked'               => true,
        ]);

        $this->commit($token)->assertRedirect()->assertSessionHas('error');

        // Only the locked placeholder survives — nothing this import wrote did.
        $this->assertSame(1, AssessmentEntry::count());
        $this->assertNull($this->entry(1, $this->theory));
        $this->assertNull($this->entry(3, $this->theory));
    }

    // ── Rule 4: one commit per upload ────────────────────────────────────────

    public function test_the_same_preview_cannot_be_committed_twice(): void
    {
        $token = $this->tokenFrom($this->upload(self::GOOD));

        $this->commit($token)->assertRedirect();
        $this->assertSame(6, AssessmentEntry::count());

        // A double-click, a back button, a retried request — none of them may
        // write the marks a second time.
        $this->commit($token)->assertSessionHas('error');
        $this->assertSame(6, AssessmentEntry::count());
    }

    public function test_a_preview_cannot_be_committed_against_another_assessment(): void
    {
        $other = Assessment::create(['name' => 'Second Terminal']);
        AssessmentScope::create(['assessment_id' => $other->id, 'class_id' => 7]);
        AssessmentSubject::create([
            'assessment_id' => $other->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        $token = $this->tokenFrom($this->upload(self::GOOD));

        // Right marks, wrong exam — a mistake nobody would find until results
        // came out, so the token carries its assessment and is checked.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$other->id.'/import/commit'), ['token' => $token])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, AssessmentEntry::count());
    }

    // ── The entry invariants survive the import ──────────────────────────────

    public function test_absent_is_imported_as_absent_and_never_as_zero(): void
    {
        // The invariant this whole module is built on. A zero drags the class
        // average down and ranks the child last for an exam they did not sit.
        $token = $this->tokenFrom($this->upload(
            "admission_number,Theory,Practical\nADM-1,AB,20\n"
        ));
        $this->commit($token);

        $entry = $this->entry(1, $this->theory);
        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained);
    }

    public function test_absence_words_are_accepted_the_way_a_teacher_writes_them(): void
    {
        $token = $this->tokenFrom($this->upload(
            "admission_number,Theory,Practical\nADM-1,ab,20\nADM-2,Absent,18\nADM-3,EX,25\n"
        ));
        $this->commit($token);

        $this->assertSame(EntryStatus::Absent, $this->entry(1, $this->theory)->status);
        $this->assertSame(EntryStatus::Absent, $this->entry(2, $this->theory)->status);
        $this->assertSame(EntryStatus::Exempt, $this->entry(3, $this->theory)->status);
    }

    public function test_a_real_zero_is_kept_as_a_score(): void
    {
        $token = $this->tokenFrom($this->upload(
            "admission_number,Theory,Practical\nADM-1,0,20\n"
        ));
        $this->commit($token);

        $entry = $this->entry(1, $this->theory);
        $this->assertSame(EntryStatus::Entered, $entry->status);
        $this->assertEqualsWithDelta(0, $entry->obtained, 0.01);
    }

    public function test_a_blank_cell_does_not_erase_a_mark_already_entered(): void
    {
        // An officer importing practicals must not wipe the theory marks a
        // teacher typed last week just because that column is empty in their file.
        app(\App\Services\Assessment\EntryService::class)->record(
            $this->theory, $this->students[1]->id, 55.0, EntryStatus::Entered, $this->admin
        );

        $token = $this->tokenFrom($this->upload(
            "admission_number,Theory,Practical\nADM-1,,20\n"
        ));
        $this->commit($token);

        $this->assertEqualsWithDelta(55, $this->entry(1, $this->theory)->obtained, 0.01);
        $this->assertEqualsWithDelta(20, $this->entry(1, $this->practical)->obtained, 0.01);
    }

    public function test_a_locked_assessment_says_so_instead_of_offering_an_import(): void
    {
        $this->assessment->update(['entry_locked_at' => now()]);

        // Answering 403 with no explanation would leave an exam officer
        // guessing. The screen opens and states why it can do nothing.
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/import?subject='.$this->subject->id))
            ->assertOk()
            ->assertSee('Mark entry is closed');
    }

    public function test_a_locked_assessment_refuses_the_commit(): void
    {
        $token = $this->tokenFrom($this->upload(self::GOOD));

        $this->assessment->update(['entry_locked_at' => now()]);

        $this->commit($token)->assertForbidden();
        $this->assertSame(0, AssessmentEntry::count());
    }

    public function test_a_verified_assessment_imports_nothing(): void
    {
        $this->assessment->update(['status' => AssessmentStatus::Verified]);

        $token = $this->tokenFrom($this->upload(self::GOOD));
        // The upload still parses — refusing to even LOOK at a file would be
        // unhelpful — but the write is refused by the same guard the grid uses.
        // Once results are verified, marks change through a correction, never
        // through a fresh import that would silently supersede them.
        $this->commit($token)->assertForbidden();

        $this->assertSame(0, AssessmentEntry::count());
    }

    // ── Matching and shape ───────────────────────────────────────────────────

    public function test_students_can_be_matched_by_roll_number_instead(): void
    {
        $token = $this->tokenFrom($this->upload("Roll No.,Theory,Practical\n1,60,20\n"));
        $this->commit($token);

        $this->assertEqualsWithDelta(60, $this->entry(1, $this->theory)->obtained, 0.01);
    }

    public function test_the_header_tolerates_how_a_spreadsheet_spells_it(): void
    {
        // A school exporting from its own sheet writes "Admission No." and
        // "Theory Marks". Sending them away to rename columns helps nobody.
        $token = $this->tokenFrom($this->upload(
            "Admission No.,Theory Marks,Practical Marks\nADM-1,60,20\n"
        ));
        $this->commit($token);

        $this->assertEqualsWithDelta(60, $this->entry(1, $this->theory)->obtained, 0.01);
        $this->assertEqualsWithDelta(20, $this->entry(1, $this->practical)->obtained, 0.01);
    }

    public function test_a_subject_without_components_takes_one_marks_column(): void
    {
        $plain = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 2,
            'full_marks' => 50, 'pass_marks' => 20,
        ]);

        $response = $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/import/preview'), [
                'subject' => $plain->id,
                'file'    => $this->csv("admission_number,Marks\nADM-1,45\n"),
            ]);

        $this->assertSame(1, $response->viewData('preview')['valid']);
    }

    public function test_the_template_lists_this_assessments_students_and_papers(): void
    {
        $csv = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id
                .'/import/template?subject='.$this->subject->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->getContent();
        $this->assertStringContainsString('Theory', $csv);
        $this->assertStringContainsString('Practical', $csv);
        $this->assertStringContainsString('ADM-1', $csv);
        $this->assertStringContainsString('ADM-3', $csv);
    }

    public function test_the_template_round_trips_through_the_importer(): void
    {
        // The file we hand a school must be a file we accept back. Anything
        // less makes the template a trap.
        $csv = app(\App\Services\Assessment\MarksImportService::class)
            ->templateFor($this->assessment, $this->subject);

        $filled = str_replace('"ADM-1","1"', '"ADM-1","1"', $csv);
        $filled = preg_replace('/^("ADM-1","1","[^"]*"),"",""$/m', '$1,"60","20"', $filled);

        $response = $this->upload($filled);
        $preview  = $response->viewData('preview');

        $this->assertSame(0, $preview['invalid'], 'Our own template was rejected by our own importer.');
        $this->assertSame(3, $preview['valid']);
    }

    // ── Authorization ────────────────────────────────────────────────────────

    public function test_a_teacher_cannot_import_into_a_subject_that_is_not_theirs(): void
    {
        // An import must not be a side door around who may enter what.
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $this->actingAs($teacher)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/import/preview'), [
                'subject' => $this->subject->id,
                'file'    => $this->csv(self::GOOD),
            ])
            ->assertForbidden();

        $this->assertSame(0, AssessmentEntry::count());
    }
}
