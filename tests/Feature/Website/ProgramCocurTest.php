<?php

namespace Tests\Feature\Website;

use App\Models\CmsProgram;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * A program's Co-Curricular section is a repeatable set of cards — each with its
 * own title, description, and uploadable image — editable from the admin.
 */
class ProgramCocurTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_co_curricular_saved_as_image_cards(): void
    {
        $tenant = $this->createTenant('cc1');
        tenancy()->initialize($tenant);
        $admin = $this->createTenantUser($tenant, ['user_type' => 1]);
        TenantFeature::create(['tenant_id' => $tenant->id, 'feature' => 'website', 'expires_at' => null]);
        $program = CmsProgram::create([
            'tenant_id' => $tenant->id, 'name' => 'Primary', 'slug' => 'primary', 'level_group' => 'school',
        ]);
        tenancy()->end();

        Storage::fake('public');

        $this->actingAs($admin)
            ->put($this->tenantUrl($tenant, "/admin/frontend/programs/{$program->id}"), [
                'name'        => 'Primary',
                'level_group' => 'school',
                'cocur'       => [
                    ['title' => 'Sports', 'description' => 'Football and athletics'],
                    ['title' => 'Music',  'description' => '', 'image' => UploadedFile::fake()->image('music.jpg')],
                    ['title' => '',        'description' => 'dropped — no title'],
                ],
            ])
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $items = CmsProgram::find($program->id)->content['co_curricular_activities'];

        $this->assertCount(2, $items, 'Empty-title rows are dropped.');
        $this->assertSame('Sports', $items[0]['title']);
        $this->assertSame('Football and athletics', $items[0]['description']);
        $this->assertNull($items[0]['image']);

        $this->assertSame('Music', $items[1]['title']);
        $this->assertNotNull($items[1]['image']);
        Storage::disk('public')->assertExists($items[1]['image']);
        tenancy()->end();
    }

    public function test_subjects_sports_and_music_also_save_as_cards(): void
    {
        $tenant = $this->createTenant('cc3');
        tenancy()->initialize($tenant);
        $admin = $this->createTenantUser($tenant, ['user_type' => 1]);
        TenantFeature::create(['tenant_id' => $tenant->id, 'feature' => 'website', 'expires_at' => null]);
        $program = CmsProgram::create([
            'tenant_id' => $tenant->id, 'name' => 'Primary', 'slug' => 'primary', 'level_group' => 'school',
        ]);
        tenancy()->end();

        $this->actingAs($admin)
            ->put($this->tenantUrl($tenant, "/admin/frontend/programs/{$program->id}"), [
                'name' => 'Primary', 'level_group' => 'school',
                'subjects' => [['title' => 'English', 'description' => 'Reading and writing']],
                'sports'   => [['title' => 'Football']],
                'music'    => [['title' => 'Choir']],
            ])
            ->assertRedirect();

        tenancy()->initialize($tenant);
        $content = CmsProgram::find($program->id)->content;
        $this->assertSame('English', $content['subjects'][0]['title']);
        $this->assertSame('Reading and writing', $content['subjects'][0]['description']);
        $this->assertSame('Football', $content['sports'][0]['title']);
        $this->assertSame('Choir', $content['music'][0]['title']);
        tenancy()->end();
    }

    public function test_seeded_programs_have_editable_co_curricular_cards(): void
    {
        $tenant = $this->createTenant('cc2');
        tenancy()->initialize($tenant);
        CmsProgram::seedDefaults($tenant->id);

        $program = CmsProgram::where('slug', 'primary-level')->firstOrFail();
        $items = $program->content['co_curricular_activities'];

        $this->assertNotEmpty($items, 'Demo co-curricular is real data, not a view fallback.');
        $this->assertIsArray($items[0]);
        $this->assertArrayHasKey('title', $items[0]);
        $this->assertArrayHasKey('image', $items[0]);
        tenancy()->end();
    }
}
