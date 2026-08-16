<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Typing a mark saves the mark.
 *
 * It did not. The status dropdown defaults to "Not entered", which is the
 * honest label for a row nobody has touched — but the save read the dropdown
 * FIRST and the typed number second. So a teacher typed 45, left the dropdown
 * alone as everybody would, and the mark was recorded as null. The screen then
 * said "Saved 8 mark(s)", because the loop counted every row it wrote whether
 * or not a number survived.
 *
 * Silent data loss with a success message on top: the worst shape a bug can
 * take, because nobody goes back to check.
 *
 * The rule these tests pin: a typed number means a mark was entered. The
 * dropdown exists to record the EXCEPTIONS — absent, exempt, withheld — and
 * those legitimately carry no number. It does not exist to confirm that the
 * digits somebody just typed were meant.
 */
class MarksSaveTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentSubject $split;
    private AssessmentComponent $theory;
    private AssessmentComponent $practical;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        foreach ([1 => 'Environmental Activities', 2 => 'Science'] as $id => $name) {
            DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => 50, 'theory_pass_marks' => 17.5,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'Second Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 4]);

        // A subject with ONE component, exactly like the screen that failed.
        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 4,
            'subject_id' => 1, 'full_marks' => 50, 'pass_marks' => 17.5,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 50, 'pass_marks' => 17.5,
        ]);

        // And one split in two, to prove the fix is not specific to one shape.
        $this->split = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 4,
            'subject_id' => 2, 'full_marks' => 100, 'pass_marks' => 40,
        ]);
        AssessmentComponent::create([
            'assessment_subject_id' => $this->split->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 27,
        ]);
        $this->practical = AssessmentComponent::create([
            'assessment_subject_id' => $this->split->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25, 'pass_marks' => 8,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 4, 'roll_number' => 1, 'admission_number' => '8025',
        ]);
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

    private function entry(AssessmentComponent $component): ?AssessmentEntry
    {
        return AssessmentEntry::where('assessment_component_id', $component->id)
            ->where('student_id', $this->student->id)
            ->first();
    }

    // ── The bug ──────────────────────────────────────────────────────────────

    public function test_a_typed_mark_saves_with_the_status_dropdown_untouched(): void
    {
        // Exactly what a teacher does: type the number, press Save. The dropdown
        // still reads "Not entered" because nobody thinks to change it — it is
        // describing the row's state BEFORE they typed.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => [
                        'c'.$this->theory->id => '45',
                        'status'              => 'not_entered',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $entry = $this->entry($this->theory);

        $this->assertNotNull($entry, 'Nothing was written at all.');
        $this->assertSame(EntryStatus::Entered, $entry->status);
        $this->assertEqualsWithDelta(45.0, $entry->obtained, 0.01,
            'The typed mark was discarded and the screen still said it saved.');
    }

    public function test_every_component_of_a_split_subject_saves(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->split->id,
                'rows' => [
                    $this->student->id => [
                        'c'.$this->split->components->first()->id => '60',
                        'c'.$this->practical->id                  => '20',
                        'status'                                  => 'not_entered',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertEqualsWithDelta(60.0, $this->entry($this->split->components->first())->obtained, 0.01);
        $this->assertEqualsWithDelta(20.0, $this->entry($this->practical)->obtained, 0.01);
    }

    public function test_the_same_holds_on_the_all_subjects_register(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry/all'), [
                'cells' => [
                    $this->student->id => [
                        $this->subject->id => [
                            'c'.$this->theory->id => '38',
                            'status'              => 'not_entered',
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertEqualsWithDelta(38.0, $this->entry($this->theory)->obtained, 0.01);
    }

    // ── What the dropdown IS for ─────────────────────────────────────────────

    public function test_absent_still_wins_over_a_stray_number(): void
    {
        // The dropdown records the exceptions, and an exception must beat a
        // number left in the box — otherwise marking somebody absent would
        // silently keep whatever was typed before.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => [
                        'c'.$this->theory->id => '45',
                        'status'              => 'absent',
                    ],
                ],
            ])
            ->assertRedirect();

        $entry = $this->entry($this->theory);

        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained, 'An absence was recorded carrying a mark.');
    }

    public function test_exempt_and_withheld_behave_the_same_way(): void
    {
        foreach ([EntryStatus::Exempt, EntryStatus::Withheld] as $status) {
            $this->actingAs($this->admin)
                ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                    'subject_id' => $this->subject->id,
                    'rows' => [
                        $this->student->id => [
                            'c'.$this->theory->id => '45',
                            'status'              => $status->value,
                        ],
                    ],
                ]);

            $entry = $this->entry($this->theory);
            $this->assertSame($status, $entry->status);
            $this->assertNull($entry->obtained);
        }
    }

    public function test_an_empty_box_stays_not_entered(): void
    {
        // Blank is still "nobody has typed anything", which is the whole reason
        // that state exists — it must not become a zero.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => [
                        'c'.$this->theory->id => '',
                        'status'              => 'not_entered',
                    ],
                ],
            ])
            ->assertRedirect();

        $entry = $this->entry($this->theory);

        $this->assertSame(EntryStatus::NotEntered, $entry->status);
        $this->assertNull($entry->obtained);
    }

    public function test_a_real_zero_is_still_a_score(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => [
                        'c'.$this->theory->id => '0',
                        'status'              => 'not_entered',
                    ],
                ],
            ])
            ->assertRedirect();

        $entry = $this->entry($this->theory);

        $this->assertSame(EntryStatus::Entered, $entry->status);
        $this->assertEqualsWithDelta(0.0, $entry->obtained, 0.01);
    }

    // ── Honest reporting ─────────────────────────────────────────────────────

    public function test_the_message_counts_marks_written_not_rows_walked(): void
    {
        // "Saved 8 mark(s)" while writing eight nulls is how this went unnoticed.
        // Empty rows are not marks.
        $second = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 4, 'roll_number' => 2,
        ]);

        $response = $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => ['c'.$this->theory->id => '45', 'status' => 'not_entered'],
                    $second->id        => ['c'.$this->theory->id => '',   'status' => 'not_entered'],
                ],
            ]);

        $this->assertStringContainsString('1 mark', session('success'));
    }

    // ── End to end: marks in, results out ────────────────────────────────────

    public function test_marks_entered_this_way_produce_a_result(): void
    {
        // The user-visible symptom was an assessment page reading "0 student(s)"
        // after a full class had been entered. Marks that do not save cannot
        // become results.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/entry'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    $this->student->id => ['c'.$this->theory->id => '45', 'status' => 'not_entered'],
                ],
            ]);

        app(\App\Services\Assessment\CalculationService::class)->calculate($this->assessment);

        $result = \App\Models\Assessment\AssessmentResult::where('assessment_id', $this->assessment->id)
            ->where('student_id', $this->student->id)
            ->first();

        $this->assertNotNull($result, 'A saved mark produced no result.');
        $this->assertEqualsWithDelta(45.0, $result->total_obtained, 0.01);
    }
}
