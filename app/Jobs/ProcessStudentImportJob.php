<?php

namespace App\Jobs;

use App\Helpers\NepaliCalendar;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ImportBatch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessStudentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1;
    public int $timeout = 0;

    public function __construct(
        public readonly int    $batchId,
        public readonly string $tenantId,
    ) {}

    public function handle(): void
    {
        $alreadyInitialized = tenancy()->initialized && tenancy()->tenant?->getTenantKey() === $this->tenantId;

        if (! $alreadyInitialized) {
            tenancy()->initialize($this->tenantId);
        }

        try {
            $this->process();
        } finally {
            if (! $alreadyInitialized) {
                tenancy()->end();
            }
        }
    }

    private function process(): void
    {
        set_time_limit(600);

        // ── Load batch ───────────────────────────────────────────────────
        $batch = ImportBatch::withoutGlobalScope('tenant')
            ->where('id', $this->batchId)
            ->where('tenant_id', $this->tenantId)
            ->first();

        if (! $batch) {
            Log::error("ProcessStudentImportJob: batch #{$this->batchId} not found");
            return;
        }

        $batch->update(['status' => 'processing']);

        $t0 = microtime(true);
        Log::info("IMPORT#{$this->batchId} started");

        // ── Static lookups (cheap, one-time) ─────────────────────────────
        $tenant    = Tenant::find($this->tenantId);
        $subdomain = $tenant?->subdomain ?? $tenant?->id ?? $this->tenantId;
        $sessionId = AcademicSessionModel::getCurrent()?->id;

        $mode            = $batch->mode ?? 'bulk';
        $fixedClassId    = ($mode === 'classwise') ? $batch->mapped_class_id    : null;
        $fixedSectionId  = ($mode === 'classwise') ? $batch->mapped_section_id  : null;
        $approvedMapping = ($mode === 'bulk')       ? ($batch->class_mapping ?? []) : [];

        $classMap = ClassModel::where('tenant_id', $this->tenantId)->where('is_delete', 0)
            ->pluck('id', 'name')
            ->mapWithKeys(fn($id, $name) => [strtolower(trim($name)) => $id]);

        $sectionMap = ClassSectionModel::where('tenant_id', $this->tenantId)->where('is_delete', 0)
            ->pluck('id', 'name')
            ->mapWithKeys(fn($id, $name) => [strtolower(trim($name)) => $id]);

        // ── Pre-load existing data into memory (avoids per-row DB queries) ─
        $usedEmails = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenantId)
            ->whereNotNull('email')
            ->pluck('email')
            ->mapWithKeys(fn($e) => [strtolower($e) => true])
            ->toArray();

        $usedAdmNums = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenantId)
            ->whereNotNull('admission_number')
            ->pluck('admission_number')
            ->mapWithKeys(fn($a) => [$a => true])
            ->toArray();

        $usernameBase = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $subdomain)) . 's';

        $usedUsernames = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenantId)
            ->pluck('username')
            ->mapWithKeys(fn($u) => [strtolower($u) => true])
            ->toArray();

        // ── Seed counters from last known values ─────────────────────────
        $currentYear = NepaliCalendar::currentYear();
        $lastAdm     = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $this->tenantId)
            ->where('user_type', 3)
            ->where('admission_number', 'like', "ADM-{$currentYear}-%")
            ->latest('id')
            ->value('admission_number');
        $admParts   = $lastAdm ? explode('-', $lastAdm) : [];
        $admCounter = $lastAdm ? ((int) end($admParts)) + 1 : 1;

        $lastUsername = User::withoutGlobalScope('tenant')
            ->where('username', 'like', $usernameBase . '%')
            ->orderByRaw('LENGTH(username) DESC, username DESC')
            ->value('username');
        $usernameCounter = $lastUsername
            ? ((int) substr($lastUsername, strlen($usernameBase))) + 1
            : 1;

        Log::info("IMPORT#{$this->batchId} pre-load done in " . round((microtime(true)-$t0)*1000) . "ms");

        // ── Hash default password ONCE ────────────────────────────────────
        $defaultHash = Hash::make('student123', ['rounds' => 4]);
        Log::info("IMPORT#{$this->batchId} bcrypt done in " . round((microtime(true)-$t0)*1000) . "ms");

        // ── Open CSV ─────────────────────────────────────────────────────
        $filePath = Storage::path($batch->file_path);

        if (! file_exists($filePath)) {
            $batch->update([
                'status'       => 'failed',
                'completed_at' => now(),
                'errors'       => [['row' => 0, 'message' => 'File not found: ' . $batch->file_path]],
            ]);
            return;
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            $batch->update([
                'status'       => 'failed',
                'completed_at' => now(),
                'errors'       => [['row' => 0, 'message' => 'Could not open import file.']],
            ]);
            return;
        }

        $validBloodGroups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
        $now              = now()->toDateTimeString();

        // ── Load AI column mapping (if admin confirmed it) ────────────────
        $columnMapping = ($batch->column_map_confirmed && ! empty($batch->column_mapping))
            ? $batch->column_mapping   // e.g. {"0":"name","1":"last_name","2":"dob"}
            : null;

        $header        = null;
        $rowNumber     = 0;
        $processedRows = 0;
        $failedRows    = 0;
        $errorLog      = [];
        $insertBuffer  = [];

        try {
            while (($row = fgetcsv($handle, 2000, ',')) !== false) {
                if ($header === null) {
                    $header = array_map('trim', $row);
                    continue;
                }

                $rowNumber++;
                while (count($row) < count($header)) $row[] = '';
                $rawRow = array_map('trim', $row);

                // ── Apply AI column mapping if available ─────────────────
                if ($columnMapping) {
                    $data = [];
                    foreach ($rawRow as $idx => $val) {
                        $field = $columnMapping[(string) $idx] ?? 'skip';
                        if ($field !== 'skip' && $val !== '') {
                            // If field already set, concatenate (e.g. full name split across cols)
                            if (isset($data[$field])) {
                                $data[$field] .= ' ' . $val;
                            } else {
                                $data[$field] = $val;
                            }
                        }
                    }
                } else {
                    // Legacy: use CSV header names directly
                    $data = array_combine($header, $rawRow);
                }

                // ── Smart data normalization ─────────────────────────────

                // 1. Gender normalization
                $genderRaw = strtolower(trim($data['gender'] ?? ''));
                $data['gender'] = match(true) {
                    in_array($genderRaw, ['m', 'male', '1', 'boy', 'छोरा', 'पुरुष'])   => 'Male',
                    in_array($genderRaw, ['f', 'female', '0', 'girl', 'छोरी', 'महिला']) => 'Female',
                    in_array($genderRaw, ['other', 'o', 'अन्य'])                        => 'Other',
                    default                                                              => ($data['gender'] ?? ''),
                };

                // 2. Blood group normalization
                $bgMap = [
                    'a+' => 'A+', 'a-' => 'A-', 'b+' => 'B+', 'b-' => 'B-',
                    'o+' => 'O+', 'o-' => 'O-', 'ab+' => 'AB+', 'ab-' => 'AB-',
                    'apos' => 'A+', 'aneg' => 'A-', 'bpos' => 'B+', 'bneg' => 'B-',
                    'opos' => 'O+', 'oneg' => 'O-', 'abpos' => 'AB+', 'abneg' => 'AB-',
                ];
                $bgRaw = strtolower(str_replace(' ', '', $data['blood_group'] ?? ''));
                if ($bgRaw && isset($bgMap[$bgRaw])) {
                    $data['blood_group'] = $bgMap[$bgRaw];
                } elseif ($bgRaw) {
                    $data['blood_group'] = strtoupper($data['blood_group']);
                }

                // 3. Date normalization — multiple formats → YYYY-MM-DD AD
                $dob = trim($data['dob'] ?? '');
                if (! empty($dob)) {
                    $dob = $this->normalizeDateToAD($dob);
                    $data['dob'] = $dob;
                }

                // 4. Phone normalization — strip country code, spaces, dashes
                $phone = preg_replace('/[\s\-\(\)\+]/', '', $data['phone_number'] ?? '');
                if (str_starts_with($phone, '977') && strlen($phone) > 10) {
                    $phone = substr($phone, 3);
                }
                $data['phone_number'] = $phone;

                // 5. Name cleanup
                $data['name']      = ucwords(strtolower(trim($data['name'] ?? '')));
                $data['last_name'] = ucwords(strtolower(trim($data['last_name'] ?? '')));

                // ── Required: name ───────────────────────────────────────
                $name = $data['name'] ?? '';
                if (empty($name)) {
                    $failedRows++;
                    $errorLog[] = ['row' => $rowNumber, 'message' => 'Missing required field: name'];
                    continue;
                }

                // ── DOB format (after normalization) ─────────────────────
                $dob = $data['dob'] ?? '';
                if (! empty($dob) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
                    $failedRows++;
                    $errorLog[] = ['row' => $rowNumber, 'message' => "Could not parse date '{$dob}'. Please use YYYY-MM-DD."];
                    continue;
                }

                // ── Blood group ──────────────────────────────────────────
                $bloodGroup = $data['blood_group'] ?? '';
                if (! empty($bloodGroup) && ! in_array(strtoupper($bloodGroup), $validBloodGroups, true)) {
                    $failedRows++;
                    $errorLog[] = ['row' => $rowNumber, 'message' => "Invalid blood group '{$bloodGroup}'."];
                    continue;
                }

                // ── Email uniqueness (in-memory) ─────────────────────────
                $email = $data['email'] ?? '';
                if (! empty($email)) {
                    if (isset($usedEmails[strtolower($email)])) {
                        $failedRows++;
                        $errorLog[] = ['row' => $rowNumber, 'message' => "Duplicate email: {$email}"];
                        continue;
                    }
                    $usedEmails[strtolower($email)] = true;
                }

                // ── Admission number (in-memory counter) ─────────────────
                $admissionNumber = $data['admission_number'] ?? '';
                if (! empty($admissionNumber)) {
                    if (isset($usedAdmNums[$admissionNumber])) {
                        $failedRows++;
                        $errorLog[] = ['row' => $rowNumber, 'message' => "Duplicate admission number: {$admissionNumber}"];
                        continue;
                    }
                } else {
                    do {
                        $admissionNumber = 'ADM-' . $currentYear . '-' . str_pad($admCounter++, 3, '0', STR_PAD_LEFT);
                    } while (isset($usedAdmNums[$admissionNumber]));
                }
                $usedAdmNums[$admissionNumber] = true;

                // ── Username — always sequential {subdomain}s001 format ──────
                do {
                    $username = $usernameBase . str_pad($usernameCounter++, 3, '0', STR_PAD_LEFT);
                } while (isset($usedUsernames[$username]));
                $usedUsernames[$username] = true;

                // ── Password (reuse hash if default) ─────────────────────
                $csvPassword = $data['password'] ?? '';
                $hash        = ! empty($csvPassword)
                    ? Hash::make($csvPassword, ['rounds' => 4])
                    : $defaultHash;

                // ── Resolve class/section ────────────────────────────────
                if ($mode === 'classwise') {
                    $classId   = $fixedClassId;
                    $sectionId = $fixedSectionId;
                } else {
                    $classRaw   = trim($data['class']   ?? $data['class_id']   ?? '');
                    $sectionRaw = trim($data['section'] ?? $data['section_id'] ?? '');
                    $mapKey     = $classRaw . '|' . $sectionRaw;

                    if (isset($approvedMapping[$mapKey])) {
                        $classId   = $approvedMapping[$mapKey]['class_id']   ?? null;
                        $sectionId = $approvedMapping[$mapKey]['section_id'] ?? null;
                    } else {
                        $classId   = $classRaw !== ''
                            ? (is_numeric($classRaw) ? (int)$classRaw : $classMap->get(strtolower($classRaw)))
                            : null;
                        $sectionId = $sectionRaw !== ''
                            ? (is_numeric($sectionRaw) ? (int)$sectionRaw : $sectionMap->get(strtolower($sectionRaw)))
                            : null;
                    }
                }

                // ── Buffer row for batch insert ──────────────────────────
                $insertBuffer[] = [
                    'tenant_id'        => $this->tenantId,
                    'user_type'        => 3,
                    'name'             => $name,
                    'last_name'        => $data['last_name']    ?? '',
                    'email'            => ! empty($email) ? $email : null,
                    'username'         => $username,
                    'password'         => $hash,
                    'gender'           => $data['gender']       ?? '',
                    'date_of_birth'    => ! empty($dob) ? $dob : null,
                    'blood_group'      => ! empty($bloodGroup) ? strtoupper($bloodGroup) : '',
                    'religion'         => $data['religion']     ?? '',
                    'mobile_number'    => $data['phone_number'] ?? '',
                    'current_address'  => $data['address']      ?? '',
                    'temp_address'     => $data['city']         ?? '',
                    'temp_province'    => $data['state']        ?? '',
                    'perm_province'    => $data['country']      ?? '',
                    'class_id'         => $classId,
                    'section_id'       => $sectionId,
                    'session_id'       => $sessionId,
                    'admission_number' => $admissionNumber,
                    'parent_id'        => ! empty($data['sibling_id']) ? (int)$data['sibling_id'] : null,
                    'status'           => 1,
                    'is_delete'        => 0,
                    'import_batch_id'  => $this->batchId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];

                // ── Flush every 50 rows ──────────────────────────────────
                if (count($insertBuffer) >= 50) {
                    try {
                        DB::table('users')->insert($insertBuffer);
                        $processedRows += count($insertBuffer);
                    } catch (\Throwable $e) {
                        // Fall back to row-by-row to isolate the bad row
                        foreach ($insertBuffer as $idx => $rowData) {
                            try {
                                DB::table('users')->insert($rowData);
                                $processedRows++;
                            } catch (\Throwable $re) {
                                $failedRows++;
                                $rn = $rowNumber - count($insertBuffer) + $idx + 1;
                                $errorLog[] = ['row' => $rn, 'message' => $re->getMessage()];
                                Log::error("ImportBatch#{$this->batchId} row {$rn}: " . $re->getMessage());
                            }
                        }
                    }
                    $insertBuffer = [];

                    // Checkpoint
                    ImportBatch::withoutGlobalScope('tenant')
                        ->where('id', $this->batchId)
                        ->update(['processed_rows' => $processedRows, 'failed_rows' => $failedRows]);
                }
            }
        } finally {
            fclose($handle);
        }

        // ── Flush remaining rows ─────────────────────────────────────────
        if (! empty($insertBuffer)) {
            try {
                DB::table('users')->insert($insertBuffer);
                $processedRows += count($insertBuffer);
            } catch (\Throwable $e) {
                foreach ($insertBuffer as $idx => $rowData) {
                    try {
                        DB::table('users')->insert($rowData);
                        $processedRows++;
                    } catch (\Throwable $re) {
                        $failedRows++;
                        $rn = $rowNumber - count($insertBuffer) + $idx + 1;
                        $errorLog[] = ['row' => $rn, 'message' => $re->getMessage()];
                    }
                }
            }
        }

        Log::info("IMPORT#{$this->batchId} all inserts done in " . round((microtime(true)-$t0)*1000) . "ms — {$processedRows} ok, {$failedRows} failed");

        // ── Finalise ────────────────────────────────────────────────────
        $finalStatus = ($processedRows === 0 && $failedRows > 0) ? 'failed' : 'completed';

        ImportBatch::withoutGlobalScope('tenant')
            ->where('id', $this->batchId)
            ->update([
                'status'         => $finalStatus,
                'processed_rows' => $processedRows,
                'failed_rows'    => $failedRows,
                'errors'         => ! empty($errorLog) ? json_encode($errorLog) : null,
                'completed_at'   => now(),
            ]);
    }

    public function failed(\Throwable $exception): void
    {
        ImportBatch::withoutGlobalScope('tenant')
            ->where('id', $this->batchId)
            ->update([
                'status'       => 'failed',
                'completed_at' => now(),
                'errors'       => json_encode([['row' => 0, 'message' => 'Job crashed: ' . $exception->getMessage()]]),
            ]);

        Log::error("ProcessStudentImportJob failed for batch #{$this->batchId}: " . $exception->getMessage());
    }

    /**
     * Try to parse any reasonable date string and return YYYY-MM-DD AD format.
     * Handles: DD/MM/YYYY, MM/DD/YYYY, DD-Mon-YYYY, BS dates (20XX), ISO, etc.
     */
    private function normalizeDateToAD(string $raw): string
    {
        $raw = trim($raw);
        if (empty($raw) || $raw === '0000-00-00') return '';

        // Already ISO format
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            // Check if it might be a Nepali BS year (2050–2090)
            $year = (int) substr($raw, 0, 4);
            if ($year >= 2050 && $year <= 2090) {
                try {
                    // bsToAd() returns a Carbon instance — use ->format(), NOT array access
                    $ad = NepaliCalendar::bsToAd($year, (int) substr($raw, 5, 2), (int) substr($raw, 8, 2));
                    return $ad->format('Y-m-d');
                } catch (\Throwable $e) {}
            }
            return $raw;
        }

        // DD/MM/YYYY or DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $raw, $m)) {
            $year = (int) $m[3];
            if ($year >= 2050 && $year <= 2090) {
                try {
                    $ad = NepaliCalendar::bsToAd($year, (int) $m[2], (int) $m[1]);
                    return $ad->format('Y-m-d');
                } catch (\Throwable $e) {}
            }
            return sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[1]);
        }

        // YYYY/MM/DD or YYYY-MM-DD (non-BS)
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $raw, $m)) {
            $year = (int) $m[1];
            if ($year >= 2050 && $year <= 2090) {
                try {
                    $ad = NepaliCalendar::bsToAd($year, (int) $m[2], (int) $m[3]);
                    return $ad->format('Y-m-d');
                } catch (\Throwable $e) {}
            }
            return sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[3]);
        }

        // Try PHP strtotime for formats like "15 Jan 2023", "Jan 15, 2023"
        $ts = @strtotime($raw);
        if ($ts && $ts > 0) {
            return date('Y-m-d', $ts);
        }

        return $raw; // Return as-is; DOB validation will catch real errors
    }
}
