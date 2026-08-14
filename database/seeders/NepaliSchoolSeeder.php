<?php

namespace Database\Seeders;

use App\Models\AcademicSessionModel;
use App\Models\Book;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\Department;
use App\Models\ExamMarkDistribution;
use App\Models\ExamTerm;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\MarksGradeModel;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * NepaliSchoolSeeder
 * ──────────────────
 * Seeds a complete, realistic Nepali school inside the first (or targeted) tenant.
 *
 * What gets created:
 *   • Academic session  2081–2082 BS (2024–2025 AD)
 *   • Classes           Nursery → Class 12  (Sections A & B for 6–10)
 *   • Subjects          NEB-aligned per class group
 *   • Class-subject     assignments
 *   • NEB grading scale (A+, A, B+, B, C+, C, D, E / NG)
 *   • Exam terms        First Terminal · Second Terminal · Final Exam
 *   • Mark distribution Theory 75 / Internal-Practical 25
 *   • Fee types         Monthly Tuition, Admission, Exam, Bus, Library
 *   • Fee groups        per class tier
 *   • Departments       5 staff departments
 *   • 30 Teachers       across departments
 *   • Support staff     accountant, librarian, office staff
 *   • 20 Parents
 *   • 120 Students      spread across all classes
 *   • 30 Library books  Nepali + English, textbooks + fiction
 *
 * Usage:
 *   php artisan db:seed --class=NepaliSchoolSeeder
 *   SEED_SUBDOMAIN=sss php artisan db:seed --class=NepaliSchoolSeeder
 */
class NepaliSchoolSeeder extends Seeder
{
    private string $tenantId;
    private int    $adminId = 1; // placeholder; resolved from DB

    // ── Entry point ────────────────────────────────────────────────────────────
    public function run(): void
    {
        $subdomain = env('SEED_SUBDOMAIN') ?: null;
        $tenant    = $subdomain
            ? Tenant::where('subdomain', $subdomain)->firstOrFail()
            : Tenant::first();

        if (! $tenant) {
            $this->command->error('No tenant found. Create a school from the super-admin panel first.');
            return;
        }

        tenancy()->initialize($tenant);
        $this->tenantId = $tenant->id;

        $this->command->info("🏫  Seeding: {$tenant->name} ({$tenant->subdomain})");
        $this->command->newLine();

        // Resolve or create the school admin user id
        $admin = User::where('user_type', 1)->first();
        $this->adminId = $admin?->id ?? 1;

        $session     = $this->seedAcademicSession();
        $classes     = $this->seedClasses();
        $subjects    = $this->seedSubjects();
                       $this->seedClassSubjects($classes, $subjects);
                       $this->seedGradeScale();
                       $this->seedExamTerms();
                       $this->seedMarkDistributions();
        $departments = $this->seedDepartments();
        $feeGroups   = $this->seedFeeGroups($session, $classes);
        $teachers    = $this->seedTeachers($departments);
                       $this->seedSupportStaff($departments);
        $parents     = $this->seedParents();
                       $this->seedStudents($classes, $session, $parents);
                       $this->seedBooks();

        tenancy()->end();

        $this->command->newLine();
        $this->command->info('✅  All done! Login password for every account: password123');
    }

    // ── 1. Academic Session ────────────────────────────────────────────────────
    private function seedAcademicSession(): AcademicSessionModel
    {
        $this->command->line('  → Academic session');

        return AcademicSessionModel::firstOrCreate(
            ['tenant_id' => $this->tenantId, 'name' => '2081-2082'],
            [
                'label'      => '2081 BS (2024-25 AD)',
                'start_date' => '2024-04-13',   // Baisakh 1, 2081
                'end_date'   => '2025-04-12',   // Chaitra 30, 2081
                'is_current' => true,
                'status'     => 1,
                'is_delete'  => 0,
                'created_by' => $this->adminId,
            ]
        );
    }

    // ── 2. Classes ─────────────────────────────────────────────────────────────
    private function seedClasses(): array
    {
        $this->command->line('  → Classes & sections');

        $classNames = [
            'Nursery', 'LKG', 'UKG',
            'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5',
            'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10',
            'Class 11', 'Class 12',
        ];

        // Classes 6–12 get A & B sections; rest get only A
        $sectionedClasses = ['Class 6','Class 7','Class 8','Class 9','Class 10','Class 11','Class 12'];

        $classMap = [];
        foreach ($classNames as $name) {
            $class = ClassModel::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name],
                ['status' => 1, 'is_delete' => 0, 'created_by' => $this->adminId]
            );

            $sections = in_array($name, $sectionedClasses) ? ['A', 'B'] : ['A'];
            foreach ($sections as $sec) {
                ClassSectionModel::firstOrCreate(
                    ['tenant_id' => $this->tenantId, 'class_id' => $class->id, 'name' => $sec],
                    ['capacity' => 40, 'status' => 1, 'is_delete' => 0, 'created_by' => $this->adminId]
                );
            }

            $classMap[$name] = $class;
        }

        return $classMap;
    }

    // ── 3. Subjects ────────────────────────────────────────────────────────────
    private function seedSubjects(): array
    {
        $this->command->line('  → Subjects');

        // [name, code, type(0=theory,1=practical), theory_full, practical_full, theory_pass, practical_pass, credit_hr]
        $subjects = [
            // Core compulsory
            ['English',                    'ENG',   0, 75, 25, 27, 8,  4],
            ['Nepali',                     'NEP',   0, 75, 25, 27, 8,  4],
            ['Mathematics',                'MATH',  0, 75, 25, 27, 8,  5],
            ['Science & Technology',       'SCI',   1, 75, 25, 27, 8,  4],
            ['Social Studies',             'SOC',   0, 75, 25, 27, 8,  4],
            ['Health, Population & Env.',  'HPE',   0, 75, 25, 27, 8,  3],
            ['Computer Science',           'COMP',  1, 75, 25, 27, 8,  2],
            ['Moral Education',            'MORAL', 0, 50, 0,  20, 0,  2],
            // +2 Science
            ['Physics',                    'PHY',   1, 75, 25, 27, 8,  4],
            ['Chemistry',                  'CHEM',  1, 75, 25, 27, 8,  4],
            ['Biology',                    'BIO',   1, 75, 25, 27, 8,  4],
            // +2 Management
            ['Accountancy',                'ACC',   0, 75, 25, 27, 8,  4],
            ['Economics',                  'ECO',   0, 75, 25, 27, 8,  4],
            ['Business Studies',           'BUS',   0, 75, 25, 27, 8,  4],
            ['Business Mathematics',       'BMATH', 0, 75, 25, 27, 8,  4],
            ['Marketing',                  'MKT',   0, 75, 25, 27, 8,  3],
            // +2 Humanities
            ['Sociology',                  'SOCIO', 0, 75, 25, 27, 8,  3],
            ['Political Science',          'POLS',  0, 75, 25, 27, 8,  3],
            ['Psychology',                 'PSY',   0, 75, 25, 27, 8,  3],
            ['History',                    'HIST',  0, 75, 25, 27, 8,  3],
            // Optional / elective
            ['Optional Mathematics',       'OMATH', 0, 75, 25, 27, 8,  5],
            ['Sanskrit',                   'SAN',   0, 75, 25, 27, 8,  3],
            ['Arts & Craft',               'ART',   1, 50, 50, 20, 20, 2],
            ['Music',                      'MUS',   1, 50, 50, 20, 20, 2],
            ['Physical Education',         'PE',    1, 25, 75, 10, 30, 2],
            ['Life Skills',                'LS',    0, 50, 0,  20, 0,  2],
            // Early childhood
            ['Number & Pre-Math',          'PREMATH',0,50, 0,  20, 0,  2],
            ['Language & Literacy',        'LANLIT', 0,50, 0,  20, 0,  2],
            ['Environmental Activities',   'ENVACT', 1,50, 0,  20, 0,  2],
        ];

        $subjectMap = [];
        foreach ($subjects as [$name, $code, $type, $theoryFull, $practicalFull, $theoryPass, $practicalPass, $creditHr]) {
            $subject = Subject::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'code' => $code],
                [
                    'name'                  => $name,
                    'type'                  => $type,
                    'theory_full_marks'     => $theoryFull,
                    'theory_pass_marks'     => $theoryPass,
                    'practical_full_marks'  => $practicalFull,
                    'practical_pass_marks'  => $practicalPass,
                    'credit_hour'           => $creditHr,
                    'theory_credit_hour'    => $creditHr,
                    'practical_credit_hour' => $type === 1 ? 1 : 0,
                    'calculate_marks'       => 1,
                    // 0 is ACTIVE on subjects, 1 is Inactive — the opposite of
                    // the usual convention. Seeding 1 made every subject this
                    // school teaches invisible to mySubject(), so classes
                    // appeared to study nothing.
                    'status'                => 0,
                    'is_delete'             => 0,
                    'created_by'            => $this->adminId,
                ]
            );
            $subjectMap[$code] = $subject;
        }

        return $subjectMap;
    }

    // ── 4. Class → Subject assignments ────────────────────────────────────────
    private function seedClassSubjects(array $classes, array $subjects): void
    {
        $this->command->line('  → Class-subject assignments');

        // Map class name → list of subject codes
        $curriculum = [
            'Nursery' => ['LANLIT','PREMATH','ENVACT','ART','MUS','PE'],
            'LKG'     => ['LANLIT','PREMATH','ENVACT','ART','MUS','PE'],
            'UKG'     => ['LANLIT','PREMATH','ENVACT','ART','MUS','PE'],
            'Class 1' => ['ENG','NEP','MATH','ENVACT','MORAL','ART','PE'],
            'Class 2' => ['ENG','NEP','MATH','ENVACT','MORAL','ART','PE'],
            'Class 3' => ['ENG','NEP','MATH','SCI','SOC','MORAL','ART','PE'],
            'Class 4' => ['ENG','NEP','MATH','SCI','SOC','MORAL','ART','PE'],
            'Class 5' => ['ENG','NEP','MATH','SCI','SOC','HPE','MORAL','ART','PE'],
            'Class 6' => ['ENG','NEP','MATH','SCI','SOC','HPE','COMP','MORAL','PE'],
            'Class 7' => ['ENG','NEP','MATH','SCI','SOC','HPE','COMP','MORAL','PE'],
            'Class 8' => ['ENG','NEP','MATH','SCI','SOC','HPE','COMP','MORAL','PE'],
            'Class 9' => ['ENG','NEP','MATH','SCI','SOC','HPE','COMP','OMATH','PE'],
            'Class 10'=> ['ENG','NEP','MATH','SCI','SOC','HPE','COMP','OMATH','PE'],
            // +2 Science
            'Class 11'=> ['ENG','NEP','PHY','CHEM','BIO','MATH','COMP','PE'],
            'Class 12'=> ['ENG','NEP','PHY','CHEM','BIO','MATH','COMP','PE'],
        ];

        foreach ($curriculum as $className => $codes) {
            $class = $classes[$className] ?? null;
            if (! $class) continue;

            // Get section IDs for this class
            $sectionIds = ClassSectionModel::where('class_id', $class->id)->pluck('id')->toArray();
            $sectionId  = $sectionIds[0] ?? null;

            foreach ($codes as $code) {
                $subject = $subjects[$code] ?? null;
                if (! $subject) continue;

                ClassSubjectModel::firstOrCreate(
                    [
                        'tenant_id'  => $this->tenantId,
                        'class_id'   => $class->id,
                        'subject_id' => $subject->id,
                        'section_id' => $sectionId,
                    ],
                    // status 0 is ACTIVE on class_subjects, 1 is Inactive — the
                    // opposite of the usual 1-means-on convention, and this
                    // seeder had it backwards. Every subject it assigned was
                    // invisible to mySubject(), so the timetable and the exam
                    // module saw a school whose classes studied nothing.
                    ['status' => 0, 'is_delete' => 0, 'created_by' => $this->adminId]
                );
            }
        }
    }

    // ── 5. NEB Grade Scale ─────────────────────────────────────────────────────
    private function seedGradeScale(): void
    {
        $this->command->line('  → NEB grade scale');

        // NEB 2078+ grading scale
        $grades = [
            ['A+', 4.0, 90, 100, 'Outstanding'],
            ['A',  3.6, 80,  89, 'Excellent'],
            ['B+', 3.2, 70,  79, 'Very Good'],
            ['B',  2.8, 60,  69, 'Good'],
            ['C+', 2.4, 50,  59, 'Satisfactory'],
            ['C',  2.0, 40,  49, 'Acceptable'],
            ['D',  1.6, 35,  39, 'Partially Acceptable'],
            ['E',  0.0,  0,  34, 'Insufficient (NG)'],
        ];

        foreach ($grades as [$name, $gp, $from, $to, $remark]) {
            MarksGradeModel::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name],
                [
                    'grade_point'  => $gp,
                    'percent_from' => $from,
                    'percent_to'   => $to,
                    'remarks'      => $remark,
                    'created_by'   => $this->adminId,
                ]
            );
        }
    }

    // ── 6. Exam Terms ──────────────────────────────────────────────────────────
    private function seedExamTerms(): void
    {
        $this->command->line('  → Exam terms');

        $terms = [
            ['First Terminal',  1],
            ['Second Terminal', 2],
            ['Final Exam',      3],
            ['Pre-Board',       4],
        ];

        foreach ($terms as [$name, $order]) {
            ExamTerm::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name],
                ['sort_order' => $order, 'status' => true, 'created_by' => $this->adminId]
            );
        }
    }

    // ── 7. Mark Distributions ─────────────────────────────────────────────────
    private function seedMarkDistributions(): void
    {
        $this->command->line('  → Mark distributions');

        // NEB standard distributions (component must be 'theory' or 'practical')
        $distributions = [
            ['Theory',    75, 27, 'theory',    1],
            ['Internal',  25,  8, 'practical', 2],
            ['Practical', 25,  8, 'practical', 3],
        ];

        foreach ($distributions as [$name, $full, $pass, $component, $sort]) {
            ExamMarkDistribution::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name],
                [
                    'full_marks'  => $full,
                    'pass_marks'  => $pass,
                    'component'   => $component,
                    'sort_order'  => $sort,
                    'status'      => 1,
                    'created_by'  => $this->adminId,
                ]
            );
        }
    }

    // ── 8. Departments ────────────────────────────────────────────────────────
    private function seedDepartments(): array
    {
        $this->command->line('  → Departments');

        $names = [
            'Administration',
            'Science Department',
            'Humanities Department',
            'Management Department',
            'Primary Section',
        ];

        $map = [];
        foreach ($names as $name) {
            $dept = Department::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name]
            );
            $map[$name] = $dept;
        }

        return $map;
    }

    // ── 9. Fee Groups & Fee Types ─────────────────────────────────────────────
    private function seedFeeGroups(AcademicSessionModel $session, array $classes): array
    {
        $this->command->line('  → Fee groups & fee types');

        // Tier → monthly tuition
        $tiers = [
            'Nursery–UKG'     => ['Nursery','LKG','UKG'],
            'Class 1–5'       => ['Class 1','Class 2','Class 3','Class 4','Class 5'],
            'Class 6–8'       => ['Class 6','Class 7','Class 8'],
            'Class 9–10 (SEE)'=> ['Class 9','Class 10'],
            '+2 (Class 11–12)'=> ['Class 11','Class 12'],
        ];

        $monthlyFees = [
            'Nursery–UKG'      => 2500,
            'Class 1–5'        => 3000,
            'Class 6–8'        => 3500,
            'Class 9–10 (SEE)' => 4000,
            '+2 (Class 11–12)' => 5000,
        ];

        $groups = [];
        foreach ($tiers as $groupName => $classNames) {
            $group = FeeGroup::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $groupName],
                [
                    'academic_session_id' => $session->id,
                    'description'         => "Fee group for {$groupName}",
                    'status'              => 1,
                    'is_delete'           => 0,
                    'created_by'          => $this->adminId,
                ]
            );
            $groups[$groupName] = $group;

            $monthly = $monthlyFees[$groupName];

            // Monthly tuition (one fee type per tier)
            FeeType::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => "Monthly Tuition ({$groupName})"],
                [
                    'amount'      => $monthly,
                    'frequency'   => 'monthly',
                    'description' => "Monthly tuition fee for {$groupName}",
                    'status'      => 1,
                    'is_delete'   => 0,
                    'created_by'  => $this->adminId,
                ]
            );
        }

        // One-time / common fee types
        // frequency must match enum: monthly, quarterly, yearly, one_time
        $commonFees = [
            ['Admission Fee',    5000,  'one_time', 'One-time admission fee'],
            ['Annual Exam Fee',  1500,  'yearly',   'NEB/internal exam fee'],
            ['Library Fee',       500,  'yearly',   'Annual library access'],
            ['Laboratory Fee',   1000,  'yearly',   'Science lab usage fee'],
            ['Computer Fee',      800,  'yearly',   'Computer lab fee'],
            ['Sports Fee',        500,  'yearly',   'Sports & ECA fee'],
            ['Bus Fee (City)',   2000,  'monthly',  'School bus – city routes'],
            ['Bus Fee (Highway)',2500,  'monthly',  'School bus – highway routes'],
        ];

        foreach ($commonFees as [$name, $amount, $frequency, $desc]) {
            FeeType::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'name' => $name],
                [
                    'amount'      => $amount,
                    'frequency'   => $frequency,
                    'description' => $desc,
                    'status'      => 1,
                    'is_delete'   => 0,
                    'created_by'  => $this->adminId,
                ]
            );
        }

        return $groups;
    }

    // ── 10. Teachers ──────────────────────────────────────────────────────────
    private function seedTeachers(array $departments): array
    {
        $this->command->line('  → 30 Teachers');

        // [first, last, gender, department key, designation]
        $teachers = [
            // Administration
            ['Ramesh',    'Poudel',    'Male',   'Administration',       'Principal'],
            ['Sita',      'Sharma',    'Female', 'Administration',       'Vice Principal'],
            ['Bikash',    'Adhikari',  'Male',   'Administration',       'Account Officer'],

            // Science
            ['Anil',      'Shrestha',  'Male',   'Science Department',   'Physics Teacher'],
            ['Binita',    'Karki',     'Female', 'Science Department',   'Chemistry Teacher'],
            ['Hari',      'Gurung',    'Male',   'Science Department',   'Biology Teacher'],
            ['Sunita',    'Rai',       'Female', 'Science Department',   'Science Teacher'],
            ['Deepak',    'Tamang',    'Male',   'Science Department',   'Maths Teacher'],
            ['Anita',     'Thapa',     'Female', 'Science Department',   'Computer Teacher'],
            ['Prakash',   'Magar',     'Male',   'Science Department',   'Maths Teacher'],

            // Management
            ['Suresh',    'Devkota',   'Male',   'Management Department','Accountancy Teacher'],
            ['Mina',      'Koirala',   'Female', 'Management Department','Economics Teacher'],
            ['Dinesh',    'Dahal',     'Male',   'Management Department','Business Studies Teacher'],
            ['Kamala',    'Bista',     'Female', 'Management Department','Marketing Teacher'],

            // Humanities
            ['Nabin',     'Subedi',    'Male',   'Humanities Department','English Teacher'],
            ['Rekha',     'Pandey',    'Female', 'Humanities Department','Nepali Teacher'],
            ['Govind',    'Ghimire',   'Male',   'Humanities Department','Social Studies Teacher'],
            ['Poonam',    'Basnet',    'Female', 'Humanities Department','History Teacher'],
            ['Tulasi',    'Chaudhary', 'Female', 'Humanities Department','Sociology Teacher'],

            // Primary
            ['Maya',      'Luitel',    'Female', 'Primary Section',      'Primary Teacher'],
            ['Sangita',   'Sapkota',   'Female', 'Primary Section',      'Primary Teacher'],
            ['Laxmi',     'Neupane',   'Female', 'Primary Section',      'Primary Teacher'],
            ['Kabita',    'Hamal',     'Female', 'Primary Section',      'Primary Teacher'],
            ['Raju',      'Rijal',     'Male',   'Primary Section',      'Primary Teacher'],
            ['Gita',      'Tiwari',    'Female', 'Primary Section',      'Primary Teacher'],
            ['Krishna',   'Lama',      'Male',   'Primary Section',      'PE Teacher'],
            ['Sumitra',   'Dhakal',    'Female', 'Primary Section',      'Music Teacher'],
            ['Prabesh',   'Acharya',   'Male',   'Primary Section',      'Arts Teacher'],
            ['Sushma',    'Khatri',    'Female', 'Primary Section',      'Primary Teacher'],
            ['Rajan',     'Baniya',    'Male',   'Primary Section',      'Primary Teacher'],
        ];

        $created = [];
        foreach ($teachers as [$first, $last, $gender, $deptKey, $designation]) {
            $dept = $departments[$deptKey] ?? null;

            $teacher = User::create([
                'tenant_id'       => $this->tenantId,
                'user_type'       => 2,
                'name'            => $first,
                'last_name'       => $last,
                'email'           => null,
                'username'        => $this->makeUsername('t'),
                'password'        => Hash::make('password123'),
                'gender'          => $gender,
                'designation_id'  => $this->designationId($designation),
                'department_id'   => $dept?->id,
                'joining_date'    => now()->subDays(rand(180, 1825))->toDateString(),
                'date_of_joining' => now()->subDays(rand(180, 1825))->toDateString(),
                'mobile_number'   => '98' . rand(10000000, 99999999),
                'qualification'   => 'M.Ed. / M.Sc.',
                'status'          => 1,
                'is_delete'       => 0,
            ]);

            $created[] = $teacher;
        }

        return $created;
    }

    // ── 11. Parents ───────────────────────────────────────────────────────────
    private function seedParents(): array
    {
        $this->command->line('  → 40 Parents');

        $parentData = [
            ['Ram Bahadur',  'Shrestha', 'Male',   '9841'],
            ['Gita',         'Sharma',   'Female', '9842'],
            ['Shyam',        'Thapa',    'Male',   '9843'],
            ['Sita',         'Gurung',   'Female', '9844'],
            ['Hari Prasad',  'Rai',      'Male',   '9845'],
            ['Kamala',       'Tamang',   'Female', '9846'],
            ['Gopal',        'Magar',    'Male',   '9847'],
            ['Radha',        'Poudel',   'Female', '9848'],
            ['Bishnu',       'Karki',    'Male',   '9849'],
            ['Durga',        'Adhikari', 'Female', '9851'],
            ['Tek Bahadur',  'Bista',    'Male',   '9852'],
            ['Parbati',      'Pandey',   'Female', '9853'],
            ['Man Bahadur',  'Subedi',   'Male',   '9854'],
            ['Bhawani',      'Dahal',    'Female', '9855'],
            ['Surya',        'Khatri',   'Male',   '9856'],
            ['Sabita',       'Chaudhary','Female', '9857'],
            ['Lok Bahadur',  'Devkota',  'Male',   '9858'],
            ['Sushila',      'Koirala',  'Female', '9859'],
            ['Padam',        'Ghimire',  'Male',   '9861'],
            ['Nirmala',      'Basnet',   'Female', '9862'],
            ['Kumar',        'Luitel',   'Male',   '9863'],
            ['Indira',       'Sapkota',  'Female', '9864'],
            ['Chandra',      'Neupane',  'Male',   '9865'],
            ['Meena',        'Hamal',    'Female', '9866'],
            ['Dilli',        'Rijal',    'Male',   '9867'],
            ['Bimala',       'Tiwari',   'Female', '9868'],
            ['Narayan',      'Lama',     'Male',   '9869'],
            ['Pushpa',       'Dhakal',   'Female', '9871'],
            ['Mohan',        'Acharya',  'Male',   '9872'],
            ['Laxmi',        'Baniya',   'Female', '9873'],
            ['Yam Bahadur',  'Tamang',   'Male',   '9874'],
            ['Saraswati',    'Shrestha', 'Female', '9875'],
            ['Karna',        'Rai',      'Male',   '9876'],
            ['Kopila',       'Gurung',   'Female', '9877'],
            ['Til Bahadur',  'Magar',    'Male',   '9878'],
            ['Srijana',      'Poudel',   'Female', '9879'],
            ['Dawa',         'Lama',     'Male',   '9881'],
            ['Phurba',       'Sherpa',   'Female', '9882'],
            ['Bikram',       'Shrestha', 'Male',   '9883'],
            ['Ambika',       'Sharma',   'Female', '9884'],
        ];

        $created = [];
        foreach ($parentData as [$first, $last, $gender, $prefix]) {
            $parent = User::create([
                'tenant_id'      => $this->tenantId,
                'user_type'      => 4,
                'name'           => $first,
                'last_name'      => $last,
                'email'          => null,
                'username'       => $this->makeUsername('p'),
                'password'       => Hash::make('password123'),
                'mobile_number'  => $prefix . rand(100000, 999999),
                'gender'         => $gender,
                'status'         => 1,
                'is_delete'      => 0,
            ]);
            $created[] = $parent->id;
        }

        return $created;
    }

    // ── 12. Students ──────────────────────────────────────────────────────────
    private function seedStudents(array $classes, AcademicSessionModel $session, array $parentIds): void
    {
        $this->command->line('  → 120 Students across all classes');

        // 120 Nepali student names (first, last)
        $names = [
            ['Aarav','Sharma'],      ['Aastha','Shrestha'],  ['Aayush','Thapa'],
            ['Abhishek','Rai'],      ['Alisha','Gurung'],    ['Amrit','Tamang'],
            ['Anisha','Magar'],      ['Ankit','Poudel'],     ['Anjali','Karki'],
            ['Anoj','Adhikari'],     ['Arjun','Bista'],      ['Astha','Pandey'],
            ['Atul','Subedi'],       ['Avash','Dahal'],      ['Ayusha','Khatri'],
            ['Bibek','Chaudhary'],   ['Bijay','Devkota'],    ['Bina','Koirala'],
            ['Binod','Ghimire'],     ['Bipasha','Basnet'],   ['Bishal','Shrestha'],
            ['Bishnu','Luitel'],     ['Bishow','Sapkota'],   ['Deeya','Neupane'],
            ['Deepak','Hamal'],      ['Dipika','Rijal'],     ['Elina','Tiwari'],
            ['Gaurav','Lama'],       ['Gita','Dhakal'],      ['Hari','Acharya'],
            ['Himal','Baniya'],      ['Ishaan','Tamang'],    ['Jyoti','Rai'],
            ['Kanchan','Gurung'],    ['Karishma','Sharma'],  ['Kritika','Thapa'],
            ['Kumar','Magar'],       ['Laxmi','Poudel'],     ['Lina','Karki'],
            ['Manish','Adhikari'],   ['Manisha','Bista'],    ['Milan','Pandey'],
            ['Mina','Subedi'],       ['Mohan','Dahal'],      ['Nabin','Khatri'],
            ['Nisha','Chaudhary'],   ['Prabesh','Devkota'],  ['Pradeep','Koirala'],
            ['Prajwal','Ghimire'],   ['Pratik','Basnet'],    ['Priya','Shrestha'],
            ['Rajan','Luitel'],      ['Rajesh','Sapkota'],   ['Rakesh','Neupane'],
            ['Ramesh','Hamal'],      ['Ranjana','Rijal'],    ['Rashmi','Tiwari'],
            ['Ravi','Lama'],         ['Rekha','Dhakal'],     ['Rohit','Acharya'],
            ['Roshan','Baniya'],     ['Rupa','Tamang'],      ['Sabina','Rai'],
            ['Sachin','Gurung'],     ['Sagun','Sharma'],     ['Sameer','Thapa'],
            ['Sandesh','Magar'],     ['Sangita','Poudel'],   ['Sanjay','Karki'],
            ['Sanju','Adhikari'],    ['Santosh','Bista'],    ['Sarika','Pandey'],
            ['Saurav','Subedi'],     ['Shila','Dahal'],      ['Shiva','Khatri'],
            ['Shreya','Chaudhary'],  ['Shrijana','Devkota'], ['Shristi','Koirala'],
            ['Siddharth','Ghimire'], ['Simran','Basnet'],    ['Smita','Shrestha'],
            ['Sofia','Luitel'],      ['Subash','Sapkota'],   ['Sujan','Neupane'],
            ['Sujata','Hamal'],      ['Sunil','Rijal'],      ['Sunita','Tiwari'],
            ['Suraj','Lama'],        ['Sushant','Dhakal'],   ['Sushila','Acharya'],
            ['Swastika','Baniya'],   ['Tridev','Tamang'],    ['Ujjwal','Rai'],
            ['Uma','Gurung'],        ['Usha','Sharma'],      ['Uttam','Thapa'],
            ['Vikram','Magar'],      ['Yasoda','Poudel'],    ['Yubraj','Karki'],
            ['Prabin','Adhikari'],   ['Puja','Bista'],       ['Rajani','Pandey'],
            ['Sajan','Subedi'],      ['Sabita','Dahal'],     ['Nishan','Khatri'],
            ['Asmita','Chaudhary'],  ['Bipin','Devkota'],    ['Prerana','Koirala'],
            ['Sudeep','Ghimire'],    ['Nitu','Basnet'],      ['Dipesh','Shrestha'],
            ['Roshani','Luitel'],    ['Prashant','Sapkota'], ['Kumari','Neupane'],
        ];

        $classNames = array_keys($classes);
        $studentsPerClass = (int) ceil(count($names) / count($classNames));
        $admNo = 8001;
        $parentIdx = 0;

        foreach ($classNames as $ci => $className) {
            $class = $classes[$className];
            $section = ClassSectionModel::where('class_id', $class->id)->first();

            $startIdx = $ci * $studentsPerClass;
            $chunk    = array_slice($names, $startIdx, $studentsPerClass);

            foreach ($chunk as $ri => [$first, $last]) {
                $dob = match (true) {
                    in_array($className, ['Nursery','LKG','UKG'])          => now()->subYears(rand(3, 5)),
                    in_array($className, ['Class 1','Class 2','Class 3'])   => now()->subYears(rand(6, 8)),
                    in_array($className, ['Class 4','Class 5'])             => now()->subYears(rand(9, 11)),
                    in_array($className, ['Class 6','Class 7','Class 8'])   => now()->subYears(rand(11, 14)),
                    in_array($className, ['Class 9','Class 10'])            => now()->subYears(rand(14, 17)),
                    default                                                 => now()->subYears(rand(16, 19)),
                };

                User::create([
                    'tenant_id'        => $this->tenantId,
                    'user_type'        => 3,
                    'name'             => $first,
                    'last_name'        => $last,
                    'email'            => null,
                    'username'         => $this->makeUsername('s'),
                    'password'         => Hash::make('password123'),
                    'admission_number' => (string) $admNo++,
                    'roll_number'      => $ri + 1,
                    'class_id'         => $class->id,
                    'section_id'       => $section?->id,
                    'session_id'       => $session->id,
                    'gender'           => rand(0, 1) ? 'Male' : 'Female',
                    'date_of_birth'    => $dob->subDays(rand(0, 365))->toDateString(),
                    'admission_date'   => now()->subDays(rand(0, 730))->toDateString(),
                    'parent_id'        => $parentIds[$parentIdx % count($parentIds)],
                    'status'           => 1,
                    'is_delete'        => 0,
                ]);

                $parentIdx++;
            }
        }
    }

    // ── 13. Support Staff (accountant, librarian, office) ─────────────────────
    private function seedSupportStaff(array $departments): void
    {
        $this->command->line('  → Support staff (accountant, librarian, office)');

        $admin = $departments['Administration'] ?? null;

        // [first, last, gender, user_type, designation]
        $staff = [
            ['Govinda', 'Pokharel', 'Male',   5, 'Accountant'],
            ['Sarala',  'Maharjan', 'Female', 6, 'Librarian'],
            ['Bhim',    'Thapa',    'Male',   2, 'Office Assistant'],
            ['Maya',    'Shakya',   'Female', 2, 'Receptionist'],
            ['Dil',     'Tamang',   'Male',   2, 'Bus Driver'],
        ];

        foreach ($staff as [$first, $last, $gender, $type, $designation]) {
            $exists = User::where('tenant_id', $this->tenantId)
                ->where('user_type', $type)
                ->where('name', $first)->where('last_name', $last)
                ->exists();

            if ($exists) {
                continue;
            }

            User::create([
                'tenant_id'       => $this->tenantId,
                'user_type'       => $type,
                'name'            => $first,
                'last_name'       => $last,
                'email'           => null,
                'username'        => $this->makeUsername('e'),
                'password'        => Hash::make('password123'),
                'gender'          => $gender,
                'designation_id'  => $this->designationId($designation),
                'department_id'   => $admin?->id,
                'joining_date'    => now()->subDays(rand(180, 1825))->toDateString(),
                'mobile_number'   => '98' . rand(10000000, 99999999),
                'status'          => 1,
                'is_delete'       => 0,
            ]);
        }
    }

    // ── 14. Library Books ──────────────────────────────────────────────────────
    private function seedBooks(): void
    {
        $this->command->line('  → 30 Library books');

        // [title, author, isbn, publisher, year, price, pages, category, language, rack, qty]
        $books = [
            ['Muna Madan',                    'Laxmi Prasad Devkota',  '9789937100001', 'Sajha Prakashan',     1936, 250, 64,  'Poetry',      'Nepali',  'A-1', 5],
            ['Shirishko Phool',               'Parijat',               '9789937100002', 'Sajha Prakashan',     1965, 300, 124, 'Fiction',     'Nepali',  'A-1', 3],
            ['Palpasa Cafe',                  'Narayan Wagle',         '9789937100003', 'Nepalaya',            2005, 450, 256, 'Fiction',     'Nepali',  'A-2', 4],
            ['Karnali Blues',                 'Buddhisagar',           '9789937100004', 'FinePrint',           2010, 480, 380, 'Fiction',     'Nepali',  'A-2', 3],
            ['Seto Dharti',                   'Amar Neupane',          '9789937100005', 'FinePrint',           2012, 495, 352, 'Fiction',     'Nepali',  'A-2', 2],
            ['Summer Love',                   'Subin Bhattarai',       '9789937100006', 'FinePrint',           2012, 350, 286, 'Fiction',     'Nepali',  'A-3', 3],
            ['Jiwan Kada Ki Phool',           'Jhamak Ghimire',        '9789937100007', 'Pairavi Prakashan',   2010, 400, 198, 'Biography',   'Nepali',  'A-3', 2],
            ['Antarmanko Yatra',              'Jagadish Ghimire',      '9789937100008', 'Pairavi Prakashan',   2008, 425, 312, 'Memoir',      'Nepali',  'A-3', 2],
            ['Nepali Brihat Shabdakosh',      'Nepal Pragya Pratisthan','9789937100009','Pragya Pratisthan',   2018, 2200,1340, 'Reference',   'Nepali',  'D-1', 2],
            ['Sano Sansar (Bal Katha)',       'Various',               '9789937100010', 'Room to Read Nepal',  2015, 150, 48,  'Children',    'Nepali',  'A-4', 6],
            ['Summit Mathematics Grade 8',    'D.R. Simkhada',         '9789937100011', 'Vidyarthi Pustak',    2022, 550, 380, 'Mathematics', 'English', 'B-1', 10],
            ['Summit Mathematics Grade 9',    'D.R. Simkhada',         '9789937100012', 'Vidyarthi Pustak',    2022, 600, 400, 'Mathematics', 'English', 'B-1', 10],
            ['Summit Mathematics Grade 10',   'D.R. Simkhada',         '9789937100013', 'Vidyarthi Pustak',    2022, 650, 420, 'Mathematics', 'English', 'B-1', 10],
            ['Principles of Physics XI',      'S.K. Gautam',           '9789937100014', 'Asmita Publication',  2021, 850, 560, 'Science',     'English', 'B-2', 8],
            ['Modern Chemistry XII',          'R.P. Adhikari',         '9789937100015', 'Heritage Publishers', 2021, 825, 540, 'Science',     'English', 'B-2', 8],
            ['Foundations of Biology XI',     'K.C. Sharma',           '9789937100016', 'Asmita Publication',  2021, 875, 580, 'Science',     'English', 'B-2', 6],
            ['Computer Science Grade 10',     'P.L. Shrestha',         '9789937100017', 'Readmore Publishers', 2023, 475, 320, 'Computer',    'English', 'B-3', 8],
            ['Social Studies Grade 9',        'B.R. Khanal',           '9789937100018', 'JBD Publication',     2022, 425, 280, 'Social',      'English', 'B-3', 10],
            ['English Grammar in Use',        'Raymond Murphy',        '9780521189064', 'Cambridge UP',        2019, 1200,380, 'Language',    'English', 'C-1', 6],
            ['Oxford English Dictionary',     'Oxford Press',          '9780199573844', 'Oxford UP',           2015, 1800,1024, 'Reference',  'English', 'D-1', 3],
            ['Harry Potter and the Philosopher\'s Stone', 'J.K. Rowling', '9780747532699', 'Bloomsbury',       1997, 950, 223, 'Fiction',     'English', 'C-2', 4],
            ['The Alchemist',                 'Paulo Coelho',          '9780062315007', 'HarperOne',           1988, 750, 208, 'Fiction',     'English', 'C-2', 3],
            ['Wings of Fire',                 'A.P.J. Abdul Kalam',    '9788173711466', 'Universities Press',  1999, 650, 180, 'Biography',   'English', 'C-3', 3],
            ['The Diary of a Young Girl',     'Anne Frank',            '9780553296983', 'Bantam',              1947, 550, 283, 'Biography',   'English', 'C-3', 2],
            ['Matilda',                       'Roald Dahl',            '9780142410370', 'Puffin Books',        1988, 600, 240, 'Children',    'English', 'C-4', 5],
            ['Charlotte\'s Web',              'E.B. White',            '9780064400558', 'HarperCollins',       1952, 575, 184, 'Children',    'English', 'C-4', 4],
            ['Atlas of Nepal',                'Survey Department',     '9789937100019', 'Government of Nepal', 2018, 1500,120, 'Reference',   'English', 'D-1', 2],
            ['General Knowledge Nepal 2081',  'M.K. Dhakal',           '9789937100020', 'Makalu Publication',  2024, 350, 256, 'Reference',   'Nepali',  'D-2', 5],
            ['Sirjanshil Lekhan',             'Various',               '9789937100021', 'Shikshak Mancha',     2019, 275, 144, 'Education',   'Nepali',  'D-2', 3],
            ['Mero Desh (Class Reader)',      'CDC Nepal',             '9789937100022', 'JEMC',                2020, 180, 96,  'Education',   'Nepali',  'A-4', 12],
        ];

        foreach ($books as [$title, $author, $isbn, $publisher, $year, $price, $pages, $category, $language, $rack, $qty]) {
            Book::firstOrCreate(
                ['tenant_id' => $this->tenantId, 'isbn' => $isbn],
                [
                    'title'          => $title,
                    'author'         => $author,
                    'publisher'      => $publisher,
                    'publish_year'   => $year,
                    'price'          => $price,
                    'pages'          => $pages,
                    'category'       => $category,
                    'language'       => $language,
                    'rack_number'    => $rack,
                    'book_condition' => 'good',
                    'can_issue'      => 1,
                    'quantity'       => $qty,
                    'available'      => $qty,
                    'fine_per_day'   => 5,
                    'status'         => 1,
                    'is_delete'      => 0,
                    'created_by'     => $this->adminId,
                ]
            );
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    private array $designationIds = [];

    private function designationId(string $name): int
    {
        return $this->designationIds[$name] ??= \App\Models\Designation::withoutGlobalScopes()
            ->firstOrCreate(['tenant_id' => $this->tenantId, 'name' => $name])
            ->id;
    }

    private array $usernameCounters = [];

    private function makeUsername(string $prefix): string
    {
        $p = strtolower($prefix);

        if (! isset($this->usernameCounters[$p])) {
            // Start after the highest existing username with this prefix
            $max = DB::table('users')
                ->where('tenant_id', $this->tenantId)
                ->where('username', 'like', $p . '%')
                ->max(DB::raw('CAST(SUBSTRING(username, 2) AS UNSIGNED)'));
            $this->usernameCounters[$p] = max((int) $max, 999);
        }

        $num = ++$this->usernameCounters[$p];
        return $p . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
