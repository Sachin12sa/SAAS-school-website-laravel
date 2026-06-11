<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI-powered CSV column mapper and data quality analyzer for student imports.
 *
 * Sends the CSV headers + first 5 sample rows to Claude and gets back:
 *   - column_mapping: {"0":"name","1":"last_name","2":"dob",...}
 *   - issues: list of data quality warnings
 *   - suggestions: human-readable tips for fixing the data
 *
 * This class never throws — failures return empty/null so the import
 * can still proceed without AI assistance.
 */
class AIImportAnalyzer
{
    /** All fields the system can accept from a CSV import */
    public const SYSTEM_FIELDS = [
        'skip'             => '— Skip / ignore this column —',
        'name'             => 'First name (required)',
        'middle_name'      => 'Middle name',
        'last_name'        => 'Last / family name',
        'admission_number' => 'Admission / roll ID',
        'roll_number'      => 'Class roll number',
        'dob'              => 'Date of birth (any date format accepted)',
        'gender'           => 'Gender (Male / Female / Other)',
        'blood_group'      => 'Blood group (A+ / B- etc.)',
        'religion'         => 'Religion',
        'phone_number'     => 'Student mobile number',
        'email'            => 'Student email address',
        'address'          => 'Home address',
        'class'            => 'Class name (e.g. Grade 1)',
        'section'          => 'Section name (e.g. A)',
        'father_name'      => "Father's full name",
        'mother_name'      => "Mother's full name",
        'parent_email'     => 'Guardian / parent email',
        'parent_phone'     => 'Guardian / parent phone',
        'password'         => 'Initial login password',
    ];

    /** Active field set — defaults to students, overridable per entity */
    private array $fields = self::SYSTEM_FIELDS;

    /** Active alias rules for the rule-based fallback */
    private ?array $aliases = null;

    /** Context line injected in the AI prompt, e.g. "library books" */
    private string $entityContext = 'students';

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Analyze a CSV file's headers and sample rows.
     *
     * @param  string  $filePath  Absolute path to the uploaded CSV
     * @param  array|null  $systemFields  field => description (defaults to student fields)
     * @param  array|null  $fieldAliases  field => [aliases] for rule-based mapping
     * @param  string  $entityContext  what kind of records the CSV holds
     * @return array{
     *   column_mapping: array<string,string>,
     *   preview: array<int, array<string,string>>,
     *   issues: string[],
     *   suggestions: string[],
     *   headers: string[],
     *   ai_used: bool
     * }
     */
    public function analyze(
        string $filePath,
        ?array $systemFields = null,
        ?array $fieldAliases = null,
        string $entityContext = 'students',
    ): array {
        $this->fields = $systemFields ?? self::SYSTEM_FIELDS;
        $this->aliases = $fieldAliases;
        $this->entityContext = $entityContext;

        [$headers, $sampleRows] = $this->readSample($filePath);

        if (empty($headers)) {
            return $this->fallback($headers, $sampleRows, ['Could not read CSV file headers.']);
        }

        // ── Rule-based normalization issues (free, instant) ──────────────────
        $issues      = $this->detectIssues($headers, $sampleRows);
        $suggestions = $this->buildSuggestions($issues);

        // ── AI column mapping ─────────────────────────────────────────────────
        $columnMapping = $this->aiMapColumns($headers, $sampleRows);

        // ── Build preview: first 5 rows with mapped field names ───────────────
        $preview = $this->buildPreview($headers, $sampleRows, $columnMapping);

        return [
            'headers'        => $headers,
            'column_mapping' => $columnMapping,
            'preview'        => $preview,
            'issues'         => $issues,
            'suggestions'    => $suggestions,
            'ai_used'        => ! empty($columnMapping),
        ];
    }

    // ── AI Mapping ────────────────────────────────────────────────────────────

    private function aiMapColumns(array $headers, array $sampleRows): array
    {
        $apiKey = config('services.claude.key');
        if (! $apiKey) {
            return $this->ruleBasedMapping($headers);
        }

        $fieldList = collect($this->fields)
            ->map(fn($desc, $key) => "- {$key}: {$desc}")
            ->implode("\n");

        $headerList = implode(', ', array_map(
            fn($i, $h) => "[{$i}] \"{$h}\"",
            array_keys($headers),
            $headers
        ));

        $sampleText = '';
        foreach (array_slice($sampleRows, 0, 3) as $idx => $row) {
            $sampleText .= 'Row '.($idx + 1).': '.implode(' | ', $row)."\n";
        }

        $prompt = <<<PROMPT
You are a CSV column mapper for a school management system in Nepal.
This CSV contains {$this->entityContext} records.

AVAILABLE SYSTEM FIELDS:
{$fieldList}

CSV HEADERS (index: name):
{$headerList}

SAMPLE DATA (first 3 rows):
{$sampleText}

TASK: Map each CSV column index to the best matching system field.
- Use "skip" for irrelevant or unknown columns
- Every column must be mapped
- Consider Nepali context: "kaksha" = class, "naam" = name, "janma" = dob, "ling" = gender
- A column like "Full Name" or "Student Name" should map to "name" (first name portion)
- If a single column contains full name, map to "name"

Return ONLY valid JSON, no explanation:
{"0": "field_name", "1": "field_name", ...}
PROMPT;

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'x-api-key'         => $apiKey,
                    'anthropic-version' => config('services.claude.version', '2023-06-01'),
                    'Content-Type'      => 'application/json',
                ])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model'      => 'claude-3-5-haiku-20241022',
                    'max_tokens' => 512,
                    'temperature'=> 0.0,
                    'messages'   => [['role' => 'user', 'content' => $prompt]],
                ]);

            if ($response->successful()) {
                $text    = $response->json('content.0.text', '');
                $decoded = json_decode(trim($text), true);

                if (is_array($decoded) && ! empty($decoded)) {
                    // Validate all values are known fields
                    $valid = array_keys($this->fields);
                    foreach ($decoded as $idx => $field) {
                        if (! in_array($field, $valid)) {
                            $decoded[$idx] = 'skip';
                        }
                    }
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AIImportAnalyzer: Claude API failed, using rule-based mapping', [
                'error' => $e->getMessage(),
            ]);
        }

        return $this->ruleBasedMapping($headers);
    }

    // ── Entity type detection (for the central Import Hub) ───────────────────

    /**
     * Classify what kind of records a CSV holds.
     *
     * @param  array<string, array{label: string, keywords: string[]}>  $candidates
     * @return array{type: string, ai_used: bool}
     */
    public function detectEntityType(string $filePath, array $candidates): array
    {
        [$headers, $sampleRows] = $this->readSample($filePath);

        if (empty($headers)) {
            return ['type' => 'students', 'ai_used' => false];
        }

        $apiKey = config('services.claude.key');

        if ($apiKey) {
            $candidateList = collect($candidates)
                ->map(fn($c, $key) => "- {$key}: {$c['label']}")
                ->implode("\n");

            $sampleText = '';
            foreach (array_slice($sampleRows, 0, 2) as $idx => $row) {
                $sampleText .= 'Row '.($idx + 1).': '.implode(' | ', $row)."\n";
            }

            $prompt = <<<PROMPT
You classify CSV files for a school management system in Nepal.

ENTITY TYPES:
{$candidateList}

CSV HEADERS: {$this->formatHeaders($headers)}

SAMPLE DATA:
{$sampleText}

TASK: Which entity type does this CSV contain?
Return ONLY valid JSON, no explanation: {"entity": "type_key"}
PROMPT;

            try {
                $response = Http::timeout(20)
                    ->withHeaders([
                        'x-api-key'         => $apiKey,
                        'anthropic-version' => config('services.claude.version', '2023-06-01'),
                        'Content-Type'      => 'application/json',
                    ])
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model'      => 'claude-3-5-haiku-20241022',
                        'max_tokens' => 64,
                        'temperature'=> 0.0,
                        'messages'   => [['role' => 'user', 'content' => $prompt]],
                    ]);

                if ($response->successful()) {
                    $decoded = json_decode(trim($response->json('content.0.text', '')), true);
                    $type    = $decoded['entity'] ?? null;

                    if ($type && isset($candidates[$type])) {
                        return ['type' => $type, 'ai_used' => true];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('AIImportAnalyzer: entity detection failed, using keyword scoring', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // ── Keyword scoring fallback ──────────────────────────────────────
        $normalized = array_map(
            fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))),
            $headers
        );

        $best = 'students';
        $bestScore = 0;

        foreach ($candidates as $type => $candidate) {
            $score = 0;
            foreach ($candidate['keywords'] as $keyword) {
                foreach ($normalized as $header) {
                    if (str_contains($header, $keyword)) {
                        $score++;
                        break;
                    }
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $type;
            }
        }

        return ['type' => $best, 'ai_used' => false];
    }

    private function formatHeaders(array $headers): string
    {
        return implode(', ', array_map(
            fn($i, $h) => "[{$i}] \"{$h}\"",
            array_keys($headers),
            $headers
        ));
    }

    // ── Rule-based fallback mapping ───────────────────────────────────────────

    private function ruleBasedMapping(array $headers): array
    {
        $rules = $this->aliases ?? [
            'name'             => ['name', 'first_name', 'firstname', 'student_name', 'full_name', 'naam', 'पूरा नाम'],
            'middle_name'      => ['middle_name', 'middle', 'midname'],
            'last_name'        => ['last_name', 'lastname', 'surname', 'family_name', 'थर'],
            'admission_number' => ['admission_number', 'adm_no', 'adm.no', 'admno', 'admission', 'roll_id'],
            'roll_number'      => ['roll_number', 'roll_no', 'rollno', 'roll'],
            'dob'              => ['dob', 'date_of_birth', 'birth_date', 'birthdate', 'janma_date', 'जन्म', 'birthdate_ad'],
            'gender'           => ['gender', 'sex', 'ling', 'लिङ्ग'],
            'blood_group'      => ['blood_group', 'blood', 'bloodgroup', 'blood_type'],
            'religion'         => ['religion', 'dharma', 'धर्म'],
            'phone_number'     => ['phone_number', 'phone', 'mobile', 'mobile_number', 'contact', 'mob'],
            'email'            => ['email', 'email_address', 'mail'],
            'address'          => ['address', 'ठेगाना', 'thegana', 'home_address'],
            'class'            => ['class', 'class_name', 'grade', 'kaksha', 'कक्षा'],
            'section'          => ['section', 'section_name', 'group', 'shakha'],
            'father_name'      => ['father_name', 'father', 'buba_ko_naam', 'बाबुको नाम'],
            'mother_name'      => ['mother_name', 'mother', 'aama_ko_naam', 'आमाको नाम'],
            'parent_email'     => ['parent_email', 'guardian_email', 'parent_mail'],
            'parent_phone'     => ['parent_phone', 'guardian_phone', 'parent_mobile'],
            'password'         => ['password', 'pass', 'passwd'],
        ];

        $mapping = [];
        foreach ($headers as $idx => $header) {
            $normalized = strtolower(trim(str_replace([' ', '-'], '_', $header)));
            $matched    = 'skip';

            // Pass 1: exact alias match wins outright — prevents e.g. an
            // "address" header partial-matching the "email_address" alias.
            foreach ($rules as $field => $aliases) {
                if (in_array($normalized, $aliases)) {
                    $matched = $field;
                    break;
                }
            }

            // Pass 2: partial match fallback
            if ($matched === 'skip') {
                foreach ($rules as $field => $aliases) {
                    foreach ($aliases as $alias) {
                        if (str_contains($normalized, $alias) || str_contains($alias, $normalized)) {
                            $matched = $field;
                            break 2;
                        }
                    }
                }
            }

            $mapping[(string) $idx] = $matched;
        }

        return $mapping;
    }

    // ── Issue Detection (rule-based, free) ────────────────────────────────────

    private function detectIssues(array $headers, array $sampleRows): array
    {
        $issues = [];

        // Check for required name column (students only — other entities vary)
        if ($this->entityContext === 'students') {
            $nameVariants = ['name', 'first_name', 'full_name', 'student_name', 'naam'];
            $hasName = false;
            foreach ($headers as $h) {
                if (in_array(strtolower(trim($h)), $nameVariants)) {
                    $hasName = true;
                    break;
                }
            }
            if (! $hasName) {
                $issues[] = '⚠️  No "name" column detected — please map the student name column manually.';
            }
        }

        // Check date formats in sample rows
        foreach ($sampleRows as $rowIdx => $row) {
            foreach ($headers as $colIdx => $header) {
                $h = strtolower($header);
                if (in_array($h, ['dob', 'date_of_birth', 'birth_date', 'birthdate'])) {
                    $val = $row[$colIdx] ?? '';
                    if (! empty($val) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                        $issues[] = "ℹ️  Date column \"{$header}\" has non-standard format (e.g. \"{$val}\") — will be auto-converted.";
                        break 2;
                    }
                }
            }
        }

        // Check gender values
        foreach ($sampleRows as $row) {
            foreach ($headers as $colIdx => $header) {
                if (strtolower($header) === 'gender') {
                    $val = strtolower(trim($row[$colIdx] ?? ''));
                    if (! empty($val) && ! in_array($val, ['male', 'female', 'other'])) {
                        $issues[] = "ℹ️  Gender column has values like \"{$row[$colIdx]}\" — will be normalized to Male/Female/Other.";
                        break 2;
                    }
                }
            }
        }

        // Check for Nepali BS dates
        foreach ($sampleRows as $row) {
            foreach ($headers as $colIdx => $header) {
                $h = strtolower($header);
                if (in_array($h, ['dob', 'date_of_birth']) || str_contains($h, 'bs') || str_contains($h, 'bikram')) {
                    $val = trim($row[$colIdx] ?? '');
                    if (preg_match('/^20[5-9]\d-\d{2}-\d{2}$/', $val)) {
                        $issues[] = "🗓️  Nepali B.S. dates detected in \"{$header}\" (e.g. {$val}) — will be auto-converted to A.D.";
                        break 2;
                    }
                }
            }
        }

        return $issues;
    }

    private function buildSuggestions(array $issues): array
    {
        $suggestions = [];
        if (empty($issues)) {
            $suggestions[] = '✅ Your CSV looks clean and ready to import!';
        }
        $suggestions[] = '📋 Review the column mapping below and adjust any incorrect assignments.';
        $suggestions[] = '👁️ Check the data preview — green = recognized, orange = will be auto-fixed, red = needs attention.';
        return $suggestions;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Read headers + first 5 data rows from a CSV.
     *
     * @return array{0: string[], 1: array[]}
     */
    private function readSample(string $filePath): array
    {
        if (! file_exists($filePath)) {
            return [[], []];
        }

        $handle  = fopen($filePath, 'r');
        $headers = [];
        $rows    = [];
        $count   = 0;

        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            if (empty($headers)) {
                $headers = array_map('trim', $row);
                continue;
            }
            while (count($row) < count($headers)) {
                $row[] = '';
            }
            $rows[] = array_map('trim', $row);
            if (++$count >= 5) break;
        }

        fclose($handle);
        return [$headers, $rows];
    }

    private function buildPreview(array $headers, array $sampleRows, array $mapping): array
    {
        $preview = [];
        foreach ($sampleRows as $row) {
            $mapped = [];
            foreach ($headers as $idx => $header) {
                $field = $mapping[(string) $idx] ?? 'skip';
                $mapped[] = [
                    'header' => $header,
                    'field'  => $field,
                    'value'  => $row[$idx] ?? '',
                ];
            }
            $preview[] = $mapped;
        }
        return $preview;
    }

    private function fallback(array $headers, array $sampleRows, array $issues): array
    {
        return [
            'headers'        => $headers,
            'column_mapping' => $this->ruleBasedMapping($headers),
            'preview'        => $this->buildPreview($headers, $sampleRows, $this->ruleBasedMapping($headers)),
            'issues'         => $issues,
            'suggestions'    => ['⚠️ AI analysis failed — using rule-based column detection.'],
            'ai_used'        => false,
        ];
    }
}
