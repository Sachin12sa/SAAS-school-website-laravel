<?php

namespace App\Services\Assessment;

use App\Models\Assessment\CalculationProfile;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassCondition;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\RemarkRule;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Setup presets — a school is configured in one click instead of a form maze.
 *
 * This is the "templates over blank pages" principle: the seven rule objects
 * are powerful precisely because they are independent, which also makes an
 * empty Setup screen intimidating. A preset writes a coherent set of them, and
 * everything stays fully editable afterwards.
 *
 * Applying a preset is ADDITIVE and idempotent by name: it never edits or
 * deletes a rule the school already has, so pressing the button twice — or
 * pressing two presets — cannot destroy existing configuration.
 */
class PresetService
{
    /**
     * The catalogue. Each preset is a plain description of what it creates, so
     * the UI can explain the outcome before anyone commits to it.
     *
     * @return array<string,array{label:string, description:string, creates:array<int,string>}>
     */
    public static function catalogue(): array
    {
        return [
            'nepal_school' => [
                'label'       => 'Nepal school — terminals + annual',
                'description' => 'NEB letter grades, pass at the lowest band, class ranking with dense positions. The common setup for a community or private school running three terminals and an annual exam.',
                'creates'     => ['NEB grading system (A+ … D)', 'Pass rule: total ≥ 35%', 'Class ranking (standard 1,1,3)', 'Automatic grade-band remarks'],
            ],
            'neb_plus_two' => [
                'label'       => 'NEB +2 — GPA and credit hours',
                'description' => 'Letter grades with credit-weighted GPA, theory and practical both required to pass. For Grade 11–12 following the NEB scheme.',
                'creates'     => ['NEB grading system', 'Pass rule: theory AND practical AND total', 'Credit-weighted GPA', 'Class ranking'],
            ],
            'marks_only' => [
                'label'       => 'Marks only — no pass, no GPA, no rank',
                'description' => 'Records marks and grades with no pass/fail verdict, no GPA and no ranking. Suits junior classes and schools that deliberately avoid ranking children.',
                'creates'     => ['Simple grading system', 'No pass rule', 'No GPA rule', 'No ranking rule'],
            ],
            'university_semester' => [
                'label'       => 'University semester — CGPA, no ranking',
                'description' => 'Credit-weighted CGPA across semesters, pass by total, and ranking switched off — universities usually publish grades without positions.',
                'creates'     => ['Letter grading system', 'Pass rule: total threshold', 'CGPA rule', 'Ranking disabled'],
            ],
            'evaluation_cas' => [
                'label'       => 'Evaluation / CAS — achievement levels',
                'description' => 'Achievement bands with no pass/fail and no ranking, matching how the CDC guideline reports continuous assessment.',
                'creates'     => ['Achievement-level grading system', 'No pass rule', 'No ranking', 'Automatic level remarks'],
            ],
        ];
    }

    /**
     * Apply a preset. Returns a human-readable list of what it actually created
     * (skipping anything already present), so the UI can report the truth
     * rather than a generic success message.
     *
     * @return array<int,string>
     */
    public function apply(string $key, ?User $actor = null): array
    {
        $actor ??= Auth::user();

        return DB::transaction(fn () => match ($key) {
            'nepal_school'        => $this->nepalSchool($actor),
            'neb_plus_two'        => $this->nebPlusTwo($actor),
            'marks_only'          => $this->marksOnly($actor),
            'university_semester' => $this->universitySemester($actor),
            'evaluation_cas'      => $this->evaluationCas($actor),
            default               => throw new \InvalidArgumentException('Unknown preset: '.$key),
        });
    }

    // ── Presets ──────────────────────────────────────────────────────────────

    /** @return array<int,string> */
    private function nepalSchool(?User $actor): array
    {
        $made = [];

        $this->gradeScale('NEB Grading', self::NEB_BANDS, 'simple', $made);
        $this->passRule('Total ≥ 35%', [['target' => 'total', 'value' => 35, 'value_type' => 'percent']], $actor, $made);
        $this->rankingRule('Class rank', ['population' => 'class'], $actor, $made);
        $this->remarkRule('Grade band remark', ['mode' => RemarkRule::MODE_BOTH, 'source' => 'grade_band'], $actor, $made);

        return $made;
    }

    /** @return array<int,string> */
    private function nebPlusTwo(?User $actor): array
    {
        $made = [];

        $this->gradeScale('NEB Grading', self::NEB_BANDS, 'credit_weighted', $made);
        $this->passRule('NEB theory + practical', [
            ['target' => 'component', 'component_type' => 'theory',    'value' => 35, 'value_type' => 'percent'],
            ['target' => 'component', 'component_type' => 'practical', 'value' => 40, 'value_type' => 'percent'],
            ['target' => 'total',                                       'value' => 35, 'value_type' => 'percent'],
        ], $actor, $made);
        $this->gpaRule('NEB credit-weighted GPA', ['methodology' => 'credit_weighted'], $actor, $made);
        $this->rankingRule('Class rank', ['population' => 'class'], $actor, $made);

        return $made;
    }

    /** @return array<int,string> */
    private function marksOnly(?User $actor): array
    {
        $made = [];

        $this->gradeScale('Simple Grading', [
            ['A', 4.0, 80, 100, 'Excellent'], ['B', 3.0, 60, 79.99, 'Good'],
            ['C', 2.0, 40, 59.99, 'Satisfactory'], ['D', 1.0, 0, 39.99, 'Needs support'],
        ], 'simple', $made);

        // The point of this preset is what it does NOT create: no pass rule,
        // no GPA rule, no ranking rule. Leaving them absent is the configuration.
        $this->calculationProfile('Simple', ['method' => 'simple'], $actor, $made);
        $made[] = 'No pass rule, GPA or ranking — marks and grades only';

        return $made;
    }

    /** @return array<int,string> */
    private function universitySemester(?User $actor): array
    {
        $made = [];

        $this->gradeScale('University Grading', self::NEB_BANDS, 'cgpa', $made);
        $this->passRule('Semester total', [['target' => 'total', 'value' => 40, 'value_type' => 'percent']], $actor, $made);
        $this->gpaRule('CGPA', ['methodology' => 'cgpa'], $actor, $made);
        // Universities usually publish grades without positions.
        $this->rankingRule('No ranking', ['is_enabled' => false], $actor, $made);

        return $made;
    }

    /** @return array<int,string> */
    private function evaluationCas(?User $actor): array
    {
        $made = [];

        $this->gradeScale('Achievement Levels', [
            ['Advanced', 4.0, 75, 100, 'उच्च — Advanced'],
            ['Proficient', 3.0, 50, 74.99, 'दक्ष — Proficient'],
            ['Basic', 2.0, 25, 49.99, 'आधारभूत — Basic'],
            ['Below Basic', 1.0, 0, 24.99, 'आधारभूतभन्दा कम — Below Basic'],
        ], 'simple', $made);

        $this->remarkRule('Achievement remark', [
            'mode' => RemarkRule::MODE_BOTH, 'source' => 'achievement_level',
        ], $actor, $made);
        $made[] = 'No pass rule or ranking — an evaluation states achievement';

        return $made;
    }

    // ── Builders (each skips anything already present, by name) ──────────────

    private const NEB_BANDS = [
        ['A+', 4.0, 90, 100,   'Outstanding'], ['A', 3.6, 80, 89.99, 'Excellent'],
        ['B+', 3.2, 70, 79.99, 'Very Good'],   ['B', 2.8, 60, 69.99, 'Good'],
        ['C+', 2.4, 50, 59.99, 'Satisfactory'],['C', 2.0, 40, 49.99, 'Acceptable'],
        ['D',  1.6, 35, 39.99, 'Basic'],
    ];

    private function gradeScale(string $name, array $bands, string $methodology, array &$made): void
    {
        if (GradeScale::where('name', $name)->exists()) {
            return;
        }

        $scale = GradeScale::create([
            'name'        => $name,
            'methodology' => $methodology,
            'is_default'  => GradeScale::count() === 0,
            'created_by'  => Auth::id(),
        ]);

        foreach ($bands as [$grade, $gp, $from, $to, $remark]) {
            MarksGradeModel::create([
                'grade_scale_id' => $scale->id, 'name' => $grade, 'grade_point' => $gp,
                'percent_from' => $from, 'percent_to' => $to, 'remarks' => $remark,
            ]);
        }

        $made[] = "Grading system “{$name}” with ".count($bands).' bands';
    }

    private function passRule(string $name, array $conditions, ?User $actor, array &$made): void
    {
        if (PassRule::where('name', $name)->exists()) {
            return;
        }

        $rule = PassRule::create(['name' => $name, 'created_by' => $actor?->id]);

        foreach ($conditions as $i => $condition) {
            PassCondition::create($condition + [
                'pass_rule_id' => $rule->id,
                'sort_order'   => $i,
            ]);
        }

        $made[] = "Pass rule “{$name}”";
    }

    private function gpaRule(string $name, array $attrs, ?User $actor, array &$made): void
    {
        if (GpaRule::where('name', $name)->exists()) {
            return;
        }

        GpaRule::create($attrs + ['name' => $name, 'created_by' => $actor?->id]);
        $made[] = "GPA rule “{$name}”";
    }

    private function rankingRule(string $name, array $attrs, ?User $actor, array &$made): void
    {
        if (RankingRule::where('name', $name)->exists()) {
            return;
        }

        RankingRule::create($attrs + ['name' => $name, 'created_by' => $actor?->id]);
        $made[] = "Ranking rule “{$name}”";
    }

    private function remarkRule(string $name, array $attrs, ?User $actor, array &$made): void
    {
        if (RemarkRule::where('name', $name)->exists()) {
            return;
        }

        RemarkRule::create($attrs + ['name' => $name, 'created_by' => $actor?->id]);
        $made[] = "Remark rule “{$name}”";
    }

    private function calculationProfile(string $name, array $attrs, ?User $actor, array &$made): void
    {
        if (CalculationProfile::where('name', $name)->exists()) {
            return;
        }

        CalculationProfile::create($attrs + ['name' => $name, 'created_by' => $actor?->id]);
        $made[] = "Calculation profile “{$name}”";
    }
}
