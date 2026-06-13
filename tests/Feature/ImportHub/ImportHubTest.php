<?php

namespace Tests\Feature\ImportHub;

use App\Models\Book;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ImportBatch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Central Import Hub: an admin uploads any CSV, the analyzer detects the
 * entity (keyword fallback — no Claude key in testing), columns are mapped,
 * and the right importer creates / rolls back records under the tenant.
 */
class ImportHubTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->tenant = $this->createTenant('hub');
        $this->admin  = $this->createTenantUser($this->tenant); // user_type 1
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Access ──────────────────────────────────────────────────────────────

    public function test_admin_can_open_the_hub(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/import-hub'))
            ->assertOk()
            ->assertSee('Central Import Hub');
    }

    public function test_teacher_cannot_open_the_hub(): void
    {
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $response = $this->actingAs($teacher)
            ->get($this->tenantUrl($this->tenant, '/admin/import-hub'));

        $this->assertFalse($response->isSuccessful());
    }

    // ── Security: malicious uploads are rejected ─────────────────────────────

    public function test_disguised_php_file_is_rejected(): void
    {
        $payload = "<?php system(\$_GET['c']); ?>\nname,email\nx,y@z.com\n";

        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent('staff.csv', $payload),
                'entity_type' => 'staff',
            ]
        )->assertSessionHas('error');

        $this->assertSame(0, ImportBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)->count(), 'No batch should be created for a rejected file.');
    }

    public function test_binary_executable_disguised_as_csv_is_rejected(): void
    {
        // ELF magic bytes — a Linux executable renamed to .csv
        $payload = "\x7fELF\x02\x01\x01".str_repeat("\x00", 60);

        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent('books.csv', $payload),
                'entity_type' => 'books',
            ]
        )->assertSessionHas('error');
    }

    // ── Templates ───────────────────────────────────────────────────────────

    public function test_templates_download_with_demo_rows(): void
    {
        foreach (['staff', 'parents', 'books', 'classes'] as $type) {
            $response = $this->actingAs($this->admin)
                ->get($this->tenantUrl($this->tenant, "/admin/import-hub/template/{$type}"));

            $response->assertOk();
            $csv = $response->streamedContent();
            // header + at least 5 demo rows
            $this->assertGreaterThan(5, substr_count($csv, "\n"), "{$type} template too small");
        }
    }

    // ── Entity detection (keyword fallback) ─────────────────────────────────

    public function test_auto_detect_routes_books_csv_to_books_importer(): void
    {
        $csv = "title,author,isbn,publisher,quantity\n".
               "Muna Madan,Laxmi Prasad Devkota,9789937100001,Sajha,3\n";

        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent('books.csv', $csv),
                'entity_type' => 'auto',
            ]
        )->assertRedirect();

        $batch = ImportBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)->latest('id')->first();

        $this->assertNotNull($batch);
        $this->assertSame('books', $batch->entity_type);
        $this->assertSame('mapping', $batch->status);
    }

    public function test_auto_detect_hands_student_csv_to_admission_flow(): void
    {
        $csv = "admission_number,name,dob,class,father_name\n".
               "8001,Aarav Sharma,2012-04-15,Class 5,Ram Sharma\n";

        $response = $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent('students.csv', $csv),
                'entity_type' => 'auto',
            ]
        );

        $response->assertRedirect();
        $this->assertStringContainsString('/admin/admission/import/', $response->headers->get('Location'));

        $batch = ImportBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)->latest('id')->first();
        $this->assertSame('students', $batch->entity_type);
    }

    // ── Staff import end-to-end ─────────────────────────────────────────────

    public function test_staff_csv_imports_and_rolls_back(): void
    {
        $csv = "name,surname,email,mobile,gender,designation,department\n".
               "Kiran,Thapa,kiran.thapa@example.com,9841000001,Male,Maths Teacher,Science Department\n".
               "Sita,Rai,sita.rai@example.com,9841000002,Female,English Teacher,Language Department\n";

        $batch = $this->uploadAndConfirm('staff', 'staff.csv', $csv, [
            0 => 'name', 1 => 'last_name', 2 => 'email', 3 => 'phone_number',
            4 => 'gender', 5 => 'designation', 6 => 'department',
        ]);

        $this->assertSame('completed', $batch->status);
        $this->assertSame(2, $batch->processed_rows);
        $this->assertSame(0, $batch->failed_rows);
        $this->assertCount(2, $batch->created_ids);

        $kiran = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->where('email', 'kiran.thapa@example.com')->first();

        $this->assertNotNull($kiran);
        $this->assertSame(2, (int) $kiran->user_type);
        $this->assertNotNull($kiran->department_id);
        $this->assertNotNull($kiran->designation_id);

        // ── Rollback removes the two staff users ─────────────────────────
        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, "/admin/import-hub/{$batch->id}/rollback")
        )->assertRedirect();

        $this->assertSame(0, User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->where('email', 'kiran.thapa@example.com')->count());
        $this->assertSame('cancelled', $batch->fresh()->status);

        // Hub index renders the batch history table without errors
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/import-hub'))
            ->assertOk()
            ->assertSee('staff.csv');
    }

    // ── Books import ────────────────────────────────────────────────────────

    public function test_books_csv_imports_with_duplicate_isbn_rejected(): void
    {
        $csv = "title,author,isbn,quantity\n".
               "Palpasa Cafe,Narayan Wagle,9789937100003,4\n".
               "Karnali Blues,Buddhisagar,9789937100004,3\n".
               "Palpasa Cafe Again,Narayan Wagle,9789937100003,1\n"; // dup ISBN

        $batch = $this->uploadAndConfirm('books', 'books.csv', $csv, [
            0 => 'title', 1 => 'author', 2 => 'isbn', 3 => 'quantity',
        ]);

        $this->assertSame(2, $batch->processed_rows);
        $this->assertSame(1, $batch->failed_rows);

        $book = Book::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->where('isbn', '9789937100003')->first();

        $this->assertSame('Palpasa Cafe', $book->title);
        $this->assertSame(4, (int) $book->quantity);
        $this->assertSame(4, (int) $book->available);
    }

    // ── Classes import ──────────────────────────────────────────────────────

    public function test_classes_csv_creates_classes_with_sections(): void
    {
        $csv = "class,sections,capacity\n".
               "Class 1,\"A, B\",35\n".
               "Class 2,A,40\n";

        $batch = $this->uploadAndConfirm('classes', 'classes.csv', $csv, [
            0 => 'name', 1 => 'sections', 2 => 'capacity',
        ]);

        $this->assertSame(2, $batch->processed_rows);

        $class1 = ClassModel::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)->where('name', 'Class 1')->first();

        $this->assertNotNull($class1);
        $this->assertSame(2, ClassSectionModel::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->where('class_id', $class1->id)->count());
    }

    // ── Parents import + child linking ──────────────────────────────────────

    public function test_parent_csv_links_child_by_admission_number(): void
    {
        $student = $this->createTenantUser($this->tenant, [
            'user_type'        => 3,
            'admission_number' => '9001',
        ]);

        $csv = "guardian_name,parent_phone,student_admission_number\n".
               "Keshav Aryal,9851040001,9001\n";

        $batch = $this->uploadAndConfirm('parents', 'parents.csv', $csv, [
            0 => 'name', 1 => 'phone_number', 2 => 'student_admission_number',
        ]);

        $this->assertSame(1, $batch->processed_rows);

        $parent = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)
            ->where('user_type', 4)->where('name', 'Keshav Aryal')->first();

        $this->assertNotNull($parent);
        $this->assertEquals($parent->id, $student->fresh()->parent_id);
    }

    // ── Shipped demo CSV files ──────────────────────────────────────────────

    public function test_demo_csv_files_auto_detect_and_import_cleanly(): void
    {
        $dir = base_path('database/demo-csv');
        $cases = [
            'staff'   => 'staff.csv',
            'parents' => 'parents.csv',
            'books'   => 'books.csv',
            'classes' => 'classes.csv',
        ];

        foreach ($cases as $expectedType => $file) {
            $this->actingAs($this->admin)->post(
                $this->tenantUrl($this->tenant, '/admin/import-hub'),
                [
                    'csv_file'    => UploadedFile::fake()->createWithContent($file, file_get_contents("{$dir}/{$file}")),
                    'entity_type' => 'auto',
                ]
            )->assertRedirect();

            $batch = ImportBatch::withoutGlobalScope('tenant')
                ->where('tenant_id', $this->tenant->id)->latest('id')->first();

            $this->assertSame($expectedType, $batch->entity_type, "{$file} was misdetected");

            // Review computes the rule-based mapping; confirm it unchanged
            $this->actingAs($this->admin)
                ->get($this->tenantUrl($this->tenant, "/admin/import-hub/{$batch->id}/review"))
                ->assertOk();

            $this->actingAs($this->admin)->post(
                $this->tenantUrl($this->tenant, "/admin/import-hub/{$batch->id}/confirm"),
                ['column_mapping' => $batch->fresh()->column_mapping]
            )->assertRedirect();

            $batch->refresh();
            $this->assertSame('completed', $batch->status);
            $this->assertSame(0, $batch->failed_rows, "{$file} had failures: ".json_encode($batch->errors));
            $this->assertGreaterThan(0, $batch->processed_rows);
        }

        // students.csv detects as students and hands over to the admission flow
        $response = $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent('students.csv', file_get_contents("{$dir}/students.csv")),
                'entity_type' => 'auto',
            ]
        );
        $response->assertRedirect();
        $this->assertStringContainsString('/admin/admission/import/', $response->headers->get('Location'));
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Upload a CSV as the given entity, confirm with an explicit mapping. */
    private function uploadAndConfirm(string $type, string $filename, string $csv, array $mapping): ImportBatch
    {
        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, '/admin/import-hub'),
            [
                'csv_file'    => UploadedFile::fake()->createWithContent($filename, $csv),
                'entity_type' => $type,
            ]
        )->assertRedirect();

        $batch = ImportBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenant->id)->latest('id')->first();

        $this->assertNotNull($batch, 'Batch was not created');
        $this->assertSame($type, $batch->entity_type);

        // Review page runs the (rule-based) analyzer
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, "/admin/import-hub/{$batch->id}/review"))
            ->assertOk();

        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, "/admin/import-hub/{$batch->id}/confirm"),
            ['column_mapping' => $mapping]
        )->assertRedirect();

        return $batch->fresh();
    }
}
