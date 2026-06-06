<?php

namespace App\Console\Commands;

use App\Models\MarksGradeModel;
use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * exam:seed-grade-bands
 *
 * Seeds a default NEB letter-grade scale into the marks_grades table for
 * tenants that have none, so result grading works out of the box. Schools
 * can edit these bands or replace them with their own scheme afterwards.
 * Idempotent — never overwrites an existing configured scale.
 */
class SeedGradeBands extends Command
{
    protected $signature = 'exam:seed-grade-bands {--tenant= : Limit to one tenant UUID}';
    protected $description = 'Seed default grade bands for tenants with none (idempotent)';

    private const NEB = [
        ['name' => 'A+', 'grade_point' => 4.0, 'percent_from' => 90, 'percent_to' => 100,   'remarks' => 'Outstanding'],
        ['name' => 'A',  'grade_point' => 3.6, 'percent_from' => 80, 'percent_to' => 89.99, 'remarks' => 'Excellent'],
        ['name' => 'B+', 'grade_point' => 3.2, 'percent_from' => 70, 'percent_to' => 79.99, 'remarks' => 'Very Good'],
        ['name' => 'B',  'grade_point' => 2.8, 'percent_from' => 60, 'percent_to' => 69.99, 'remarks' => 'Good'],
        ['name' => 'C+', 'grade_point' => 2.4, 'percent_from' => 50, 'percent_to' => 59.99, 'remarks' => 'Satisfactory'],
        ['name' => 'C',  'grade_point' => 2.0, 'percent_from' => 40, 'percent_to' => 49.99, 'remarks' => 'Acceptable'],
        ['name' => 'D',  'grade_point' => 1.6, 'percent_from' => 35, 'percent_to' => 39.99, 'remarks' => 'Basic / Pass'],
    ];

    public function handle(): int
    {
        $tenants = $this->option('tenant')
            ? Tenant::where('id', $this->option('tenant'))->get()
            : Tenant::all();

        $total = 0;
        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                if (MarksGradeModel::count() > 0) {
                    $this->line("→ {$tenant->name}: already has grade bands — skipped");
                    continue;
                }

                foreach (self::NEB as $band) {
                    MarksGradeModel::create($band + ['created_by' => null]);
                    $total++;
                }
                $this->line("→ {$tenant->name}: seeded " . count(self::NEB) . ' default NEB grade bands');
            } catch (\Throwable $e) {
                $this->error("  {$tenant->name}: " . $e->getMessage());
            } finally {
                tenancy()->end();
            }
        }

        $this->newLine();
        $this->info("Done. {$total} grade band(s) seeded.");
        return 0;
    }
}
