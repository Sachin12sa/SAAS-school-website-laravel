<?php

namespace App\Services\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentSubject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk marks import (audit gap G5) — upload → validate → preview → commit.
 *
 * An exam officer with 1,200 students types marks from paper for a week. Every
 * other entity in this system can be imported; marks — the most numerous data
 * a school produces — could only be typed.
 *
 * Four rules, all from the specification and all enforced here rather than in
 * the controller, so no future caller can skip one:
 *
 *   1. **Never commit before preview.** Parsing produces a token; committing
 *      requires that token. There is no path that reads a file and writes in a
 *      single request.
 *   2. **Row-level errors.** A bad row names the student and says what is
 *      wrong, so it can be fixed in the spreadsheet rather than hunted for.
 *   3. **No partial commit.** Either every valid row is written or none is.
 *   4. **One commit per upload.** The token is consumed, so a double submit
 *      cannot write the same marks twice.
 *
 * The file mirrors the grid: one column per component, so a subject split into
 * theory and practical imports both. A cell holds a number, a blank, or an
 * absence word — "AB" beside a name is how a paper mark sheet already records
 * it, and demanding a parallel status column for that would be a worse form of
 * the same information.
 *
 * Writing goes through EntryService, so the maximum-marks guard, the
 * absent-is-not-zero invariant and the entry lock apply identically to an
 * import, the grid and any future API.
 */
class MarksImportService
{
    /** Long enough to check a class list, short enough not to hoard uploads. */
    private const PREVIEW_TTL = 1800;   // 30 minutes

    /** A single file larger than this is a whole school, not a subject. */
    private const MAX_ROWS = 2000;

    /** What a teacher writes in a marks cell instead of a number. */
    private const ABSENCE_WORDS = [
        'ab' => EntryStatus::Absent,   'abs' => EntryStatus::Absent,
        'absent' => EntryStatus::Absent,
        'ex' => EntryStatus::Exempt,   'exempt' => EntryStatus::Exempt,
        'na' => EntryStatus::NotApplicable, 'n/a' => EntryStatus::NotApplicable,
    ];

    public function __construct(private EntryService $entries) {}

    /**
     * Parse and validate an upload. Writes nothing.
     *
     * @return array{token:string,rows:Collection,columns:Collection,valid:int,invalid:int}
     */
    public function preview(Assessment $assessment, AssessmentSubject $subject, UploadedFile $file): array
    {
        $columns = $this->columnsFor($subject);
        $records = $this->readCsv($file, $columns);

        $students    = $assessment->enrolledStudents();
        $byAdmission = $this->index($students, 'admission_number');
        $byRoll      = $this->index($students, 'roll_number');

        $seen = [];

        $rows = $records->map(function (array $record, int $i) use ($byAdmission, $byRoll, $columns, &$seen) {
            $key     = $this->normalise((string) ($record['admission_number'] ?? $record['roll_number'] ?? ''));
            $student = $byAdmission[$key] ?? $byRoll[$key] ?? null;

            $cells = $columns->map(fn ($col) => $this->parseCell(
                (string) ($record['col:'.$col['key']] ?? ''),
                $col,
            ))->all();

            $error = match (true) {
                $student === null => 'No student in this assessment matches "'.
                    ($record['admission_number'] ?? $record['roll_number'] ?? '').'".',

                // The same child twice in one file means one of the two rows is
                // wrong, and silently keeping the last would hide it.
                isset($seen[$student->id]) => 'This student also appears on line '.$seen[$student->id].'.',

                default => collect($cells)->pluck('error')->filter()->first(),
            };

            if ($student && ! isset($seen[$student->id])) {
                $seen[$student->id] = $i + 2;
            }

            return [
                'line'    => $i + 2,          // +1 zero-index, +1 header row
                'key'     => $record['admission_number'] ?? $record['roll_number'] ?? '',
                'student' => $student,
                'name'    => $student ? trim($student->name.' '.$student->last_name) : null,
                'cells'   => $cells,
                'error'   => $error,
            ];
        });

        $token = 'marks-import:'.Str::uuid()->toString();

        Cache::put($token, [
            'assessment_id' => $assessment->id,
            'subject_id'    => $subject->id,
            // Only valid rows are stored. An invalid row must be fixed in the
            // file and re-uploaded — never quietly committed later.
            'rows' => $rows->whereNull('error')->map(fn ($r) => [
                'student_id' => $r['student']->id,
                'cells'      => collect($r['cells'])->map(fn ($c) => [
                    'component_id' => $c['component_id'],
                    'value'        => $c['value'],
                    'status'       => $c['status']?->value,
                ])->all(),
            ])->values()->all(),
        ], self::PREVIEW_TTL);

        return [
            'token'   => $token,
            'rows'    => $rows,
            'columns' => $columns,
            'valid'   => $rows->whereNull('error')->count(),
            'invalid' => $rows->whereNotNull('error')->count(),
        ];
    }

    /**
     * Commit a previewed upload.
     *
     * @return array{saved:int,students:int}
     * @throws ImportException when the token is unknown, expired, already used,
     *         or belongs to another assessment.
     */
    public function commit(Assessment $assessment, string $token, ?User $actor = null): array
    {
        $payload = Cache::get($token);

        if (! $payload) {
            throw new ImportException(
                'That preview has expired or has already been imported. Upload the file again.'
            );
        }

        // A token from another assessment would write the right marks against
        // the wrong exam — a mistake nobody would find until results came out.
        if ((int) $payload['assessment_id'] !== (int) $assessment->id) {
            throw new ImportException('That preview belongs to a different assessment.');
        }

        $subject = $assessment->subjects()->with('components')->find($payload['subject_id']);

        if (! $subject) {
            throw new ImportException('That subject is no longer part of this assessment.');
        }

        $targets = $subject->components->keyBy('id');
        $saved   = 0;

        // Consume the token BEFORE writing. Two simultaneous submits then race
        // for one key, and only the winner reaches the transaction — with the
        // atomic driver this is a genuine lock, and even on a plain cache the
        // window shrinks to microseconds.
        if (! Cache::pull($token)) {
            throw new ImportException('That import is already being processed.');
        }

        // All or nothing: a half-imported class is worse than none, because
        // nobody can tell which half.
        DB::transaction(function () use ($payload, $subject, $targets, $actor, &$saved) {
            foreach ($payload['rows'] as $row) {
                foreach ($row['cells'] as $cell) {
                    // A blank cell is "not typed yet", not an instruction to
                    // erase a mark someone already entered by hand.
                    if ($cell['status'] === null) {
                        continue;
                    }

                    $target = $cell['component_id'] ? $targets->get($cell['component_id']) : $subject;
                    if (! $target) {
                        throw new ImportException('A component in that preview no longer exists.');
                    }

                    $this->entries->record(
                        $target,
                        (int) $row['student_id'],
                        $cell['value'] !== null ? (float) $cell['value'] : null,
                        EntryStatus::from($cell['status']),
                        $actor,
                    );
                    $saved++;
                }
            }
        });

        return ['saved' => $saved, 'students' => count($payload['rows'])];
    }

    /**
     * A starting file: this assessment's roster, with an empty column per
     * component. A school should never have to guess our column names.
     */
    public function templateFor(Assessment $assessment, AssessmentSubject $subject): string
    {
        $columns = $this->columnsFor($subject);

        $head = array_merge(
            ['admission_number', 'roll_number', 'student_name'],
            $columns->pluck('label')->all(),
        );

        $out = $this->csvLine($head);

        foreach ($assessment->enrolledStudents() as $student) {
            $out .= $this->csvLine(array_merge([
                (string) $student->admission_number,
                (string) $student->roll_number,
                trim($student->name.' '.$student->last_name),
            ], array_fill(0, $columns->count(), '')));
        }

        return $out;
    }

    /**
     * One column per component, or a single "Marks" column when the subject is
     * not split. Exactly the shape of the entry grid.
     *
     * @return Collection<int,array{key:string,label:string,component_id:?int,max:float}>
     */
    public function columnsFor(AssessmentSubject $subject): Collection
    {
        if ($subject->components->isNotEmpty()) {
            return $subject->components->map(fn ($c) => [
                'key'          => $this->normalise((string) $c->name),
                'label'        => (string) $c->name,
                'component_id' => (int) $c->id,
                'max'          => (float) $c->full_marks,
            ])->values();
        }

        return collect([[
            'key'          => 'marks',
            'label'        => 'Marks',
            'component_id' => null,
            'max'          => $subject->effectiveFullMarks(),
        ]]);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Read one cell: a number, a blank, or an absence word.
     *
     * @return array{component_id:?int,value:?string,status:?EntryStatus,raw:string,error:?string}
     */
    private function parseCell(string $raw, array $column): array
    {
        $raw  = trim($raw);
        $cell = ['component_id' => $column['component_id'], 'value' => null, 'status' => null, 'raw' => $raw, 'error' => null];

        if ($raw === '') {
            return $cell;   // not typed yet — legitimate, and writes nothing
        }

        $word = Str::lower($raw);
        if (isset(self::ABSENCE_WORDS[$word])) {
            // Absent and exempt carry no number, by the invariant this whole
            // module is built on: a zero is a score, an absence is not.
            return [...$cell, 'status' => self::ABSENCE_WORDS[$word]];
        }

        if (! is_numeric($raw)) {
            return [...$cell, 'error' => $column['label'].': "'.$raw.'" is not a number. '.
                'Write AB for absent, EX for exempt, or leave it blank.'];
        }

        $value = (float) $raw;

        if ($value < 0) {
            return [...$cell, 'error' => $column['label'].': a mark cannot be negative.'];
        }

        if ($value > $column['max']) {
            return [...$cell, 'error' => $column['label'].': '.$raw.' is above the maximum of '.
                $this->trim($column['max']).'.'];
        }

        return [...$cell, 'value' => $raw, 'status' => EntryStatus::Entered];
    }

    /** @return Collection<int,array<string,string>> */
    private function readCsv(UploadedFile $file, Collection $columns): Collection
    {
        $handle = @fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new ImportException('That file could not be read.');
        }

        try {
            $header = fgetcsv($handle);
            if ($header === false) {
                throw new ImportException('That file is empty.');
            }

            $map = $this->mapHeader($header, $columns);

            if (! in_array('admission_number', $map, true) && ! in_array('roll_number', $map, true)) {
                throw new ImportException(
                    'That file has no admission number or roll number column, so its rows '.
                    'cannot be matched to students. Download the template to start from.'
                );
            }

            $matched = collect($map)->filter(fn ($v) => str_starts_with((string) $v, 'col:'));
            if ($matched->isEmpty()) {
                throw new ImportException(
                    'That file has no marks column. Expected '.
                    $columns->pluck('label')->join(' and ').'.'
                );
            }

            $rows = collect();
            while (($record = fgetcsv($handle)) !== false) {
                if (count(array_filter($record, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;   // blank line
                }

                if ($rows->count() >= self::MAX_ROWS) {
                    throw new ImportException(
                        'That file has more than '.self::MAX_ROWS.' rows. Import one class at a time.'
                    );
                }

                $assoc = [];
                foreach ($record as $i => $value) {
                    if (isset($map[$i])) {
                        $assoc[$map[$i]] = trim((string) $value);
                    }
                }
                $rows->push($assoc);
            }

            if ($rows->isEmpty()) {
                throw new ImportException('That file has a header but no rows.');
            }

            return $rows->values();
        } finally {
            fclose($handle);
        }
    }

    /**
     * Match the file's header to what we need.
     *
     * Tolerant on purpose: a school exporting from its own spreadsheet writes
     * "Admission No.", "Roll", "Theory Marks". Refusing those would send an
     * exam officer back to rename columns for no reason.
     *
     * @return array<int,string>
     */
    private function mapHeader(array $header, Collection $columns): array
    {
        $map = [];

        foreach ($header as $i => $name) {
            $key = $this->normalise((string) $name);

            if ($key === '') {
                continue;
            }

            // A component name wins over the generic rules: a component
            // actually called "Roll Play" must not be read as a roll number.
            $column = $columns->first(fn ($c) => $c['key'] === $key)
                ?: $columns->first(fn ($c) => $c['key'] !== '' && str_contains($key, $c['key']));

            $map[$i] = match (true) {
                $column !== null                => 'col:'.$column['key'],
                str_contains($key, 'admission') => 'admission_number',
                str_contains($key, 'roll')      => 'roll_number',
                str_contains($key, 'mark')      => 'col:'.$columns->first()['key'],
                default                         => $key,
            };
        }

        return $map;
    }

    /** @return array<string,User> */
    private function index(Collection $students, string $field): array
    {
        return $students
            ->filter(fn ($s) => filled($s->{$field}))
            ->keyBy(fn ($s) => $this->normalise((string) $s->{$field}))
            ->all();
    }

    /** Lower-cased, punctuation-free — so "Admission No." matches "admission_no". */
    private function normalise(string $value): string
    {
        return Str::of($value)->lower()->replace([' ', '-', '.', '_'], '')->trim()->toString();
    }

    private function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function csvLine(array $fields): string
    {
        return implode(',', array_map(
            fn ($f) => '"'.str_replace('"', '""', (string) $f).'"',
            $fields
        ))."\n";
    }
}
