<?php

namespace App\Services\Import;

use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ParentImporter extends BaseImporter
{
    private ?array $usedEmails = null;
    private ?array $usedUsernames = null;
    private ?array $studentsByAdmission = null;
    private ?string $usernameBase = null;
    private int $usernameCounter = 0;

    public function type(): string
    {
        return 'parents';
    }

    public function label(): string
    {
        return 'Parents / Guardians';
    }

    public function icon(): string
    {
        return 'bi-people';
    }

    public function systemFields(): array
    {
        return [
            'skip'                     => '— Skip / ignore this column —',
            'name'                     => 'First name (required)',
            'last_name'                => 'Last / family name',
            'email'                    => 'Email address',
            'phone_number'             => 'Mobile number',
            'gender'                   => 'Gender (Male / Female / Other)',
            'address'                  => 'Home address',
            'student_admission_number' => "Child's admission number (links parent to student)",
            'password'                 => 'Initial login password (default: password123)',
        ];
    }

    public function fieldAliases(): array
    {
        return [
            'name'                     => ['name', 'first_name', 'firstname', 'full_name', 'parent_name', 'guardian_name', 'father_name', 'naam'],
            'last_name'                => ['last_name', 'lastname', 'surname', 'family_name'],
            'email'                    => ['email', 'email_address', 'mail', 'parent_email', 'guardian_email'],
            'phone_number'             => ['phone_number', 'phone', 'mobile', 'mobile_number', 'contact', 'parent_phone', 'guardian_phone'],
            'gender'                   => ['gender', 'sex'],
            'address'                  => ['address', 'home_address', 'thegana'],
            'student_admission_number' => ['student_admission_number', 'admission_number', 'student_adm', 'child_admission', 'ward_admission', 'student_id'],
            'password'                 => ['password', 'pass', 'passwd'],
        ];
    }

    public function detectionKeywords(): array
    {
        return ['guardian', 'parent', 'ward', 'occupation', 'child'];
    }

    public function templateColumns(): array
    {
        return ['name', 'last_name', 'email', 'phone_number', 'gender', 'address', 'student_admission_number'];
    }

    public function sampleRows(): array
    {
        return [
            ['Keshav',   'Aryal',   'keshav.aryal@example.com',   '9851040001', 'Male',   'Kathmandu-7, Chabahil',   '8001'],
            ['Sharmila', 'Bhandari','sharmila.bhandari@example.com', '9851040002', 'Female', 'Lalitpur-9, Imadol',   '8002'],
            ['Dil',      'Kunwar',  'dil.kunwar@example.com',     '9851040003', 'Male',   'Bhaktapur-2, Suryabinayak', '8003'],
            ['Goma',     'Regmi',   'goma.regmi@example.com',     '9851040004', 'Female', 'Kathmandu-14, Kalanki',  '8004'],
            ['Chandra',  'Thami',   'chandra.thami@example.com',  '9851040005', 'Male',   'Kageshwori Manohara-5',  '8005'],
            ['Indira',   'Gautam',  'indira.gautam@example.com',  '9851040006', 'Female', 'Tokha-3, Basundhara',    '8006'],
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

        $parent = new User;
        $parent->tenant_id       = $tenantId;
        $parent->user_type       = 4;
        $parent->name            = $name;
        $parent->last_name       = trim($data['last_name'] ?? '') ?: null;
        $parent->email           = $email;
        $parent->username        = $this->nextUsername();
        $parent->password        = Hash::make(trim($data['password'] ?? '') ?: 'password123');
        $parent->mobile_number   = trim($data['phone_number'] ?? '') ?: null;
        $parent->gender          = $this->normalizeGender($data['gender'] ?? null);
        $parent->perm_address    = trim($data['address'] ?? '') ?: null;
        $parent->status          = 1;
        $parent->is_delete       = 0;
        $parent->import_batch_id = $batch->id;
        $parent->save();

        $this->createdIds[] = $parent->id;
        $this->usedUsernames[$parent->username] = true;
        if ($email) {
            $this->usedEmails[$email] = true;
        }

        // Link to child by admission number (best effort — bad numbers are ignored)
        $admission = trim($data['student_admission_number'] ?? '');
        if ($admission !== '' && isset($this->studentsByAdmission[$admission])) {
            $studentId = $this->studentsByAdmission[$admission];

            User::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('id', $studentId)
                ->whereNull('parent_id')
                ->update(['parent_id' => $parent->id]);

            $pivotExists = DB::table('student_parent')
                ->where('student_id', $studentId)
                ->where('parent_id', $parent->id)
                ->exists();

            if (! $pivotExists) {
                DB::table('student_parent')->insert([
                    'student_id' => $studentId,
                    'parent_id'  => $parent->id,
                ]);
            }
        }

        return null;
    }

    public function rollback(ImportBatch $batch): int
    {
        $ids = $batch->created_ids ?? [];

        if (empty($ids)) {
            return 0;
        }

        DB::table('student_parent')->whereIn('parent_id', $ids)->delete();

        User::withoutGlobalScope('tenant')
            ->where('tenant_id', $batch->tenant_id)
            ->whereIn('parent_id', $ids)
            ->update(['parent_id' => null]);

        return User::withoutGlobalScope('tenant')
            ->where('tenant_id', $batch->tenant_id)
            ->where('user_type', 4)
            ->whereIn('id', $ids)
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

        $this->studentsByAdmission = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('user_type', 3)
            ->whereNotNull('admission_number')
            ->pluck('id', 'admission_number')
            ->toArray();

        // Subdomain-prefixed usernames, e.g. "saintp001" (matching students/staff).
        $subdomain = \App\Models\Tenant::find($tenantId)?->subdomain ?? $tenantId;
        $this->usernameBase = preg_replace('/[^a-z0-9]/', '', strtolower((string) $subdomain)).'p';
    }

    private function nextUsername(): string
    {
        do {
            $username = $this->usernameBase.str_pad((string) ++$this->usernameCounter, 3, '0', STR_PAD_LEFT);
        } while (isset($this->usedUsernames[$username]));

        return $username;
    }
}
