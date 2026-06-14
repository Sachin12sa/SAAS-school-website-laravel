<?php

namespace App\Services\Import;

use App\Models\Department;
use App\Models\Designation;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffImporter extends BaseImporter
{
    private ?array $usedEmails = null;
    private ?array $usedUsernames = null;
    private ?string $usernameBase = null;
    private int $usernameCounter = 0;

    public function type(): string
    {
        return 'staff';
    }

    public function label(): string
    {
        return 'Staff & Teachers';
    }

    public function icon(): string
    {
        return 'bi-person-badge';
    }

    public function systemFields(): array
    {
        return [
            'skip'          => '— Skip / ignore this column —',
            'name'          => 'First name (required)',
            'last_name'     => 'Last / family name',
            'email'         => 'Email address',
            'phone_number'  => 'Mobile number',
            'gender'        => 'Gender (Male / Female / Other)',
            'dob'           => 'Date of birth',
            'blood_group'   => 'Blood group (A+ / B- etc.)',
            'religion'      => 'Religion',
            'qualification' => 'Qualification (e.g. M.Ed, B.Sc)',
            'department'    => 'Department name (e.g. Science Department)',
            'designation'   => 'Designation / job title (e.g. Maths Teacher)',
            'joining_date'  => 'Joining date',
            'address'       => 'Home address',
            'username'      => 'Login username (auto-generated if blank)',
            'password'      => 'Initial login password (default: password123)',
        ];
    }

    public function fieldAliases(): array
    {
        return [
            'name'          => ['name', 'first_name', 'firstname', 'full_name', 'staff_name', 'teacher_name', 'employee_name', 'naam'],
            'last_name'     => ['last_name', 'lastname', 'surname', 'family_name', 'थर'],
            'email'         => ['email', 'email_address', 'mail'],
            'phone_number'  => ['phone_number', 'phone', 'mobile', 'mobile_number', 'contact', 'mob'],
            'gender'        => ['gender', 'sex', 'ling'],
            'dob'           => ['dob', 'date_of_birth', 'birth_date', 'birthdate'],
            'blood_group'   => ['blood_group', 'blood', 'bloodgroup'],
            'religion'      => ['religion', 'dharma'],
            'qualification' => ['qualification', 'degree', 'education'],
            'department'    => ['department', 'dept', 'faculty'],
            'designation'   => ['designation', 'position', 'job_title', 'title', 'role', 'post'],
            'joining_date'  => ['joining_date', 'join_date', 'joined', 'date_of_joining', 'hire_date'],
            'address'       => ['address', 'home_address', 'thegana'],
            'username'      => ['username', 'login', 'user_name'],
            'password'      => ['password', 'pass', 'passwd'],
        ];
    }

    public function detectionKeywords(): array
    {
        return ['designation', 'department', 'joining', 'qualification', 'salary', 'staff', 'teacher', 'employee'];
    }

    public function templateColumns(): array
    {
        return ['name', 'last_name', 'email', 'phone_number', 'gender', 'dob',
            'qualification', 'department', 'designation', 'joining_date', 'address'];
    }

    public function sampleRows(): array
    {
        return [
            ['Rajendra', 'Bhattarai', 'rajendra.bhattarai@example.com', '9841200001', 'Male',   '1985-03-12', 'M.Ed',  'Science Department',    'Physics Teacher',   '2022-04-15', 'Kathmandu-10, Baneshwor'],
            ['Sarita',   'Niraula',   'sarita.niraula@example.com',     '9841200002', 'Female', '1990-07-22', 'B.Ed',  'Language Department',   'English Teacher',   '2023-01-10', 'Lalitpur-3, Pulchowk'],
            ['Krishna',  'Oli',       'krishna.oli@example.com',        '9841200003', 'Male',   '1988-11-05', 'M.Sc',  'Science Department',    'Maths Teacher',     '2021-08-01', 'Bhaktapur-5'],
            ['Muna',     'Khadka',    'muna.khadka@example.com',        '9841200004', 'Female', '1992-02-18', 'B.A',   'Language Department',   'Nepali Teacher',    '2023-06-20', 'Kathmandu-16, Balaju'],
            ['Dipendra', 'Rawal',     'dipendra.rawal@example.com',     '9841200005', 'Male',   '1983-09-30', 'M.A',   'Management Department', 'Economics Teacher', '2020-02-12', 'Kirtipur-2'],
            ['Pramila',  'Bohara',    'pramila.bohara@example.com',     '9841200006', 'Female', '1995-12-08', 'B.Sc',  'Science Department',    'Computer Teacher',  '2024-03-05', 'Kathmandu-32, Koteshwor'],
            ['Tilak',    'Joshi',     'tilak.joshi@example.com',        '9841200007', 'Male',   '1980-06-14', 'B.P.E', 'Sports Department',     'Sports Teacher',    '2019-07-18', 'Madhyapur Thimi-4'],
            ['Renuka',   'Pant',      'renuka.pant@example.com',        '9841200008', 'Female', '1987-04-25', 'B.F.A', 'Primary Wing',          'Art Teacher',       '2022-09-01', 'Lalitpur-14, Satdobato'],
        ];
    }

    public function importRow(array $data, ImportBatch $batch): ?string
    {
        $tenantId = $batch->tenant_id;
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            return 'Missing name';
        }

        $this->loadCaches($tenantId);

        $email = strtolower(trim($data['email'] ?? '')) ?: null;
        if ($email && isset($this->usedEmails[$email])) {
            return "Duplicate email: {$email}";
        }

        $username = strtolower(trim($data['username'] ?? ''));
        if ($username === '' || isset($this->usedUsernames[$username])) {
            $username = $this->nextUsername();
        }

        $staff = new User;
        $staff->tenant_id       = $tenantId;
        $staff->user_type       = 2;
        $staff->name            = $name;
        $staff->last_name       = trim($data['last_name'] ?? '') ?: null;
        $staff->email           = $email;
        $staff->username        = $username;
        $staff->password        = Hash::make(trim($data['password'] ?? '') ?: 'password123');
        $staff->mobile_number   = trim($data['phone_number'] ?? '') ?: null;
        $staff->gender          = $this->normalizeGender($data['gender'] ?? null);
        $staff->date_of_birth   = $this->parseDate($data['dob'] ?? null);
        $staff->blood_group     = trim($data['blood_group'] ?? '') ?: null;
        $staff->religion        = trim($data['religion'] ?? '') ?: null;
        $staff->qualification   = trim($data['qualification'] ?? '') ?: null;
        $staff->joining_date    = $this->parseDate($data['joining_date'] ?? null) ?? now()->toDateString();
        $staff->perm_address    = trim($data['address'] ?? '') ?: null;
        $staff->department_id   = $this->resolveDepartment($tenantId, $data['department'] ?? null);
        $staff->designation_id  = $this->resolveDesignation($tenantId, $data['designation'] ?? null);
        $staff->status          = 1;
        $staff->is_delete       = 0;
        $staff->import_batch_id = $batch->id;
        $staff->save();

        $this->createdIds[] = $staff->id;
        $this->usedUsernames[$username] = true;
        if ($email) {
            $this->usedEmails[$email] = true;
        }

        return null;
    }

    public function rollback(ImportBatch $batch): int
    {
        return User::withoutGlobalScope('tenant')
            ->where('tenant_id', $batch->tenant_id)
            ->where('user_type', 2)
            ->whereIn('id', $batch->created_ids ?? [])
            ->delete();
    }

    // ── Internals ────────────────────────────────────────────────────────

    private function loadCaches(string $tenantId): void
    {
        if ($this->usedEmails !== null) {
            return;
        }

        $this->usedEmails = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)->whereNotNull('email')
            ->pluck('email')->mapWithKeys(fn ($e) => [strtolower($e) => true])->toArray();

        $this->usedUsernames = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->pluck('username')->mapWithKeys(fn ($u) => [strtolower((string) $u) => true])->toArray();

        // Usernames are prefixed with the school subdomain + role letter, e.g.
        // "sainte001" — matching the student import (subdomain + "s" + number).
        $subdomain = \App\Models\Tenant::find($tenantId)?->subdomain ?? $tenantId;
        $this->usernameBase = preg_replace('/[^a-z0-9]/', '', strtolower((string) $subdomain)).'e';
    }

    private function nextUsername(): string
    {
        do {
            $username = $this->usernameBase.str_pad((string) ++$this->usernameCounter, 3, '0', STR_PAD_LEFT);
        } while (isset($this->usedUsernames[$username]));

        return $username;
    }

    private array $departmentCache = [];

    private function resolveDepartment(string $tenantId, ?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $key = strtolower($name);

        return $this->departmentCache[$key] ??= Department::withoutGlobalScope('tenant')
            ->firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $name],
            )->id;
    }

    private array $designationCache = [];

    private function resolveDesignation(string $tenantId, ?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $key = strtolower($name);

        return $this->designationCache[$key] ??= Designation::withoutGlobalScope('tenant')
            ->firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $name],
            )->id;
    }
}
