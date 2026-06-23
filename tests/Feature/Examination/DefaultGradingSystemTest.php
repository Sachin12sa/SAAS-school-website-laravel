<?php

namespace Tests\Feature\Examination;

use App\Models\ExamModel;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * School Settings → Academic → default_grading_system feeds the default
 * grading system new exams start with (ExamModel::defaultGradingSystem),
 * validated against the systems the exam form actually offers.
 */
class DefaultGradingSystemTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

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

    public function test_falls_back_to_neb_marks_grade_when_unset(): void
    {
        $this->assertSame('neb_marks_grade', ExamModel::defaultGradingSystem());
    }

    public function test_uses_a_supported_configured_value(): void
    {
        SiteSetting::set('default_grading_system', 'neb_gpa');
        $this->assertSame('neb_gpa', ExamModel::defaultGradingSystem());

        SiteSetting::set('default_grading_system', 'percentage');
        $this->assertSame('percentage', ExamModel::defaultGradingSystem());
    }

    public function test_ignores_values_the_exam_form_cannot_represent(): void
    {
        // 'letter' is a valid setting value but the exam form has no letter-only
        // option, so it must fall back rather than preselect nothing.
        SiteSetting::set('default_grading_system', 'letter');
        $this->assertSame('neb_marks_grade', ExamModel::defaultGradingSystem());

        SiteSetting::set('default_grading_system', 'garbage');
        $this->assertSame('neb_marks_grade', ExamModel::defaultGradingSystem());
    }
}
