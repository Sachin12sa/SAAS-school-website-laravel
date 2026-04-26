<?php

namespace Database\Seeders;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds one school tenant with 30 employees, 100 students, 20 parents.
 *
 * Usage:
 *   php artisan db:seed --class=SchoolDataSeeder
 *
 * To target a specific school, set SEED_SUBDOMAIN env var:
 *   SEED_SUBDOMAIN=sss php artisan db:seed --class=SchoolDataSeeder
 */
class SchoolDataSeeder extends Seeder
{
    public function run(): void
    {
        $subdomain = env('SEED_SUBDOMAIN') ?: null;

        $tenant = $subdomain
            ? Tenant::where('subdomain', $subdomain)->firstOrFail()
            : Tenant::first();

        if (! $tenant) {
            $this->command->error('No tenant found. Create a school first.');
            return;
        }

        tenancy()->initialize($tenant);

        $this->command->info("Seeding school: {$tenant->name} ({$tenant->subdomain})");

        $session = AcademicSessionModel::getCurrent();
        $class   = ClassModel::first();

        // ── 30 Employees (teachers) ─────────────────────────────────────
        $this->command->info('Creating 30 employees…');
        $empNames = [
            ['Aarav','Sharma'],['Biraj','Thapa'],['Chitra','Rai'],['Deepa','Gurung'],
            ['Elina','Shrestha'],['Firoj','Tamang'],['Gita','Magar'],['Hari','Poudel'],
            ['Indira','Karki'],['Janak','Adhikari'],['Kamala','Bista'],['Lokesh','Pandey'],
            ['Mina','Subedi'],['Nabin','Dahal'],['Ojha','Khatri'],['Priya','Chaudhary'],
            ['Rajan','Devkota'],['Sita','Koirala'],['Tulasi','Ghimire'],['Uma','Basnet'],
            ['Vijay','Tiwari'],['Wangdi','Lama'],['Xena','Rai'],['Yamuna','Dhakal'],
            ['Zenith','Acharya'],['Alok','Rijal'],['Bina','Luitel'],['Chetan','Neupane'],
            ['Dina','Sapkota'],['Esha','Hamal'],
        ];
        foreach ($empNames as [$first, $last]) {
            User::create([
                'tenant_id'    => $tenant->id,
                'user_type'    => 2,
                'role'         => 'teacher',
                'name'         => $first,
                'last_name'    => $last,
                'email'        => null,
                'username'     => User::generateUsername($tenant->subdomain, 'e'),
                'password'     => Hash::make('password123'),
                'joining_date' => now()->subDays(rand(30, 730)),
                'gender'       => rand(0,1) ? 'Male' : 'Female',
                'status'       => 1,
                'is_delete'    => 0,
            ]);
        }

        // ── 20 Parents ──────────────────────────────────────────────────
        $this->command->info('Creating 20 parents…');
        $parentNames = [
            ['Ram','Sharma'],['Shyam','Thapa'],['Hari','Rai'],['Gita','Gurung'],
            ['Sita','Shrestha'],['Maya','Tamang'],['Laxmi','Magar'],['Radha','Poudel'],
            ['Sarita','Karki'],['Bimala','Adhikari'],['Kamala','Bista'],['Parbati','Pandey'],
            ['Durga','Subedi'],['Bhawani','Dahal'],['Menuka','Khatri'],['Sabita','Chaudhary'],
            ['Rekha','Devkota'],['Sushila','Koirala'],['Indira','Ghimire'],['Nirmala','Basnet'],
        ];
        $createdParents = [];
        foreach ($parentNames as [$first, $last]) {
            $parent = User::create([
                'tenant_id'      => $tenant->id,
                'user_type'      => 4,
                'role'           => 'parent',
                'name'           => $first,
                'last_name'      => $last,
                'email'          => null,
                'username'       => User::generateUsername($tenant->subdomain, 'p'),
                'password'       => Hash::make('password123'),
                'mobile_number'  => '98' . rand(10000000, 99999999),
                'gender'         => rand(0,1) ? 'Male' : 'Female',
                'status'         => 1,
                'is_delete'      => 0,
            ]);
            $createdParents[] = $parent->id;
        }

        // ── 100 Students ────────────────────────────────────────────────
        $this->command->info('Creating 100 students…');
        $firstNames = ['Aarav','Aastha','Aayush','Abhishek','Alisha','Amrit','Anisha','Ankit',
                       'Anjali','Anoj','Arjun','Astha','Atul','Avash','Ayusha','Bibek','Bijay',
                       'Bina','Binod','Bipasha','Bishal','Bishnu','Bishow','Deeya','Deepak',
                       'Dipika','Elina','Gaurav','Gita','Hari','Himal','Ishaan','Jyoti','Kanchan',
                       'Karishma','Kritika','Kumar','Laxmi','Lina','Manish','Manisha','Milan',
                       'Mina','Mohan','Nabin','Nisha','Prabesh','Pradeep','Prajwal','Pratik',
                       'Priya','Rajan','Rajesh','Rakesh','Ramesh','Ranjana','Rashmi','Ravi',
                       'Rekha','Rohit','Roshan','Rupa','Sabina','Sachin','Sagun','Sameer',
                       'Sandesh','Sangita','Sanjay','Sanju','Santosh','Sarika','Saurav','Shila',
                       'Shiva','Shreya','Shrijana','Shristi','Siddharth','Simran','Smita',
                       'Sofia','Subash','Sujan','Sujata','Sunil','Sunita','Suraj','Sushant',
                       'Sushila','Swastika','Tridev','Ujjwal','Uma','Usha','Uttam','Vikram',
                       'Yasoda','Yubraj'];
        $lastNames = ['Sharma','Thapa','Rai','Gurung','Shrestha','Tamang','Magar','Poudel',
                      'Karki','Adhikari','Bista','Pandey','Subedi','Dahal','Khatri','Chaudhary',
                      'Devkota','Koirala','Ghimire','Basnet'];

        $admissionCounter = (int) User::where('user_type', 3)->max('admission_number') + 1;

        for ($i = 0; $i < 100; $i++) {
            $firstName = $firstNames[$i] ?? ('Student' . ($i + 1));
            $lastName  = $lastNames[$i % count($lastNames)];

            User::create([
                'tenant_id'        => $tenant->id,
                'user_type'        => 3,
                'role'             => 'student',
                'name'             => $firstName,
                'last_name'        => $lastName,
                'email'            => null,
                'username'         => User::generateUsername($tenant->subdomain, 's'),
                'password'         => Hash::make('password123'),
                'admission_number' => str_pad($admissionCounter++, 5, '0', STR_PAD_LEFT),
                'roll_number'      => $i + 1,
                'class_id'         => $class?->id,
                'session_id'       => $session?->id,
                'gender'           => rand(0, 1) ? 'Male' : 'Female',
                'date_of_birth'    => now()->subYears(rand(5, 18))->subDays(rand(0, 365))->toDateString(),
                'admission_date'   => now()->subDays(rand(0, 365))->toDateString(),
                'status'           => 1,
                'is_delete'        => 0,
                'parent_id'        => $createdParents[$i % count($createdParents)] ?? null,
            ]);
        }

        tenancy()->end();

        $this->command->info('Done! 30 employees + 20 parents + 100 students seeded.');
        $this->command->info('Login password for all: password123');
        $this->command->info("Username format: {$tenant->subdomain}001, {$tenant->subdomain}002 …");
    }
}
