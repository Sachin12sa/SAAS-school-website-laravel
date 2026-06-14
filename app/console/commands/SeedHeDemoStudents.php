<?php

namespace App\Console\Commands;

use App\Models\HigherEd\Batch;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * he:demo-students — create demo Higher-Education students and enrol them in a
 * program + batch (+ first level), so the HE module has data to work with.
 */
class SeedHeDemoStudents extends Command
{
    protected $signature = 'he:demo-students
        {--tenant= : Tenant id or subdomain (required)}
        {--program= : Program id or name (default: first program)}
        {--batch= : Batch id or name (default: first batch of the program)}
        {--count=50 : How many demo students to create}';

    protected $description = 'Create demo Higher-Education students enrolled in a program/batch';

    private array $firstNames = [
        'Aarav', 'Anish', 'Bibek', 'Dipesh', 'Gaurav', 'Hari', 'Kiran', 'Manish', 'Nabin', 'Prakash',
        'Rajan', 'Sagar', 'Suman', 'Umesh', 'Yogesh', 'Aasha', 'Anita', 'Bina', 'Deepa', 'Gita',
        'Kamala', 'Laxmi', 'Manisha', 'Nisha', 'Puja', 'Rita', 'Sarita', 'Sunita', 'Tara', 'Usha',
    ];

    private array $lastNames = [
        'Adhikari', 'Bhandari', 'Chaudhary', 'Dahal', 'Gurung', 'Karki', 'Lama', 'Magar',
        'Nepali', 'Oli', 'Pandey', 'Rai', 'Shrestha', 'Thapa', 'Yadav',
    ];

    public function handle(): int
    {
        $tenantOpt = $this->option('tenant');
        if (! $tenantOpt) {
            $this->error('Pass --tenant=<id|subdomain>. Available tenants:');
            Tenant::all()->each(fn ($t) => $this->line("  {$t->id}   {$t->subdomain}   {$t->name}"));

            return self::FAILURE;
        }

        $tenant = Tenant::where('id', $tenantOpt)->orWhere('subdomain', $tenantOpt)->first();
        if (! $tenant) {
            $this->error("Tenant '{$tenantOpt}' not found.");

            return self::FAILURE;
        }

        $count = max(1, (int) $this->option('count'));

        try {
            tenancy()->initialize($tenant);

            $program = $this->resolve(Program::query()->where('is_delete', 0), $this->option('program'));
            if (! $program) {
                $this->error('No Higher-Education program found. Create one under Programs first.');

                return self::FAILURE;
            }

            $batch = $this->resolve(Batch::where('program_id', $program->id), $this->option('batch'));
            if (! $batch) {
                $this->error("Program '{$program->name}' has no batch. Create one under Batches first.");

                return self::FAILURE;
            }

            $firstLevel = ProgramLevel::where('program_id', $program->id)->orderBy('level_number')->first();

            $this->info("Tenant:  {$tenant->name}");
            $this->info("Program: {$program->name}");
            $this->info("Batch:   {$batch->name}");
            $this->info('Level:   '.($firstLevel->label ?? '— none —')."   ×   {$count} students");
            $this->newLine();

            $prefix = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($tenant->subdomain ?? $tenant->id))).'s';
            $seq = User::where('user_type', 3)->where('username', 'like', $prefix.'%')->count();
            $codeBase = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $program->name) ?: 'HE', 0, 3));

            DB::transaction(function () use ($count, $program, $batch, $firstLevel, $tenant, $prefix, $codeBase, &$seq) {
                for ($i = 1; $i <= $count; $i++) {
                    $first = $this->firstNames[array_rand($this->firstNames)];
                    $last  = $this->lastNames[array_rand($this->lastNames)];

                    do {
                        $seq++;
                        $username = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                    } while (User::where('username', $username)->exists());

                    $student = new User;
                    $student->tenant_id = $tenant->id;
                    $student->user_type = 3;
                    $student->name      = $first;
                    $student->last_name = $last;
                    $student->gender    = $i % 2 ? 'Male' : 'Female';
                    $student->email     = strtolower($first.'.'.$last.$seq.'@example.com');
                    $student->username  = $username;
                    $student->password  = Hash::make('password123');
                    $student->status    = 1;
                    $student->is_delete = 0;
                    $student->save();

                    $enrollment = ProgramEnrollment::create([
                        'student_id'        => $student->id,
                        'program_id'        => $program->id,
                        'batch_id'          => $batch->id,
                        'enrollment_number' => $codeBase.'-'.$batch->id.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                        'enrollment_date'   => now()->toDateString(),
                        'status'            => 'active',
                    ]);

                    if ($firstLevel) {
                        LevelEnrollment::create([
                            'program_enrollment_id' => $enrollment->id,
                            'program_level_id'      => $firstLevel->id,
                            'status'                => 'enrolled',
                        ]);
                    }
                }
            });

            $this->info("✓ Created {$count} demo students and enrolled them in {$program->name} / {$batch->name}.");
            $this->line('  Login username prefix: '.$prefix.'…   ·   password: password123');
        } catch (\Throwable $e) {
            $this->error('Failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            tenancy()->end();
        }

        return self::SUCCESS;
    }

    /** Resolve a program/batch by id or name, else the first row. */
    private function resolve($query, $opt)
    {
        if ($opt) {
            return (clone $query)
                ->where(fn ($q) => $q->where('id', $opt)->orWhere('name', 'like', "%{$opt}%"))
                ->first();
        }

        return $query->orderBy('id')->first();
    }
}
