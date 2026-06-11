<?php

namespace App\Services\Import;

use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ImportBatch;
use Illuminate\Support\Facades\Auth;

class ClassImporter extends BaseImporter
{
    public function type(): string
    {
        return 'classes';
    }

    public function label(): string
    {
        return 'Classes & Sections';
    }

    public function icon(): string
    {
        return 'bi-grid-3x3-gap';
    }

    public function systemFields(): array
    {
        return [
            'skip'     => '— Skip / ignore this column —',
            'name'     => 'Class name (required, e.g. Class 5)',
            'sections' => 'Sections — comma separated (e.g. "A, B")',
            'capacity' => 'Section capacity (students per section)',
        ];
    }

    public function fieldAliases(): array
    {
        return [
            'name'     => ['name', 'class', 'class_name', 'grade', 'kaksha'],
            'sections' => ['sections', 'section', 'section_names', 'groups', 'shakha'],
            'capacity' => ['capacity', 'max_students', 'size', 'limit'],
        ];
    }

    public function detectionKeywords(): array
    {
        return ['sections', 'capacity', 'grade', 'class_name'];
    }

    public function templateColumns(): array
    {
        return ['name', 'sections', 'capacity'];
    }

    public function sampleRows(): array
    {
        return [
            ['Nursery',  'A',       '25'],
            ['LKG',      'A',       '25'],
            ['UKG',      'A',       '25'],
            ['Class 1',  'A, B',    '35'],
            ['Class 2',  'A, B',    '35'],
            ['Class 3',  'A',       '40'],
            ['Class 4',  'A',       '40'],
            ['Class 5',  'A',       '40'],
            ['Class 6',  'A, B',    '40'],
            ['Class 7',  'A, B',    '40'],
            ['Class 8',  'A, B',    '40'],
            ['Class 9',  'A, B',    '45'],
            ['Class 10', 'A, B, C', '45'],
        ];
    }

    public function importRow(array $data, ImportBatch $batch): ?string
    {
        $tenantId = $batch->tenant_id;
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            return 'Missing class name';
        }

        $existing = ClassModel::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_delete', 0)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            // Class exists — still add any new sections to it
            $added = $this->addSections($existing, $data, $tenantId);

            return $added > 0 ? null : "Class \"{$name}\" already exists — skipped";
        }

        $class = ClassModel::create([
            'tenant_id'  => $tenantId,
            'name'       => $name,
            'status'     => 1,
            'is_delete'  => 0,
            'created_by' => Auth::id(),
        ]);

        $this->createdIds[] = 'class:'.$class->id;
        $this->addSections($class, $data, $tenantId);

        return null;
    }

    public function rollback(ImportBatch $batch): int
    {
        $classIds = $sectionIds = [];

        foreach ($batch->created_ids ?? [] as $entry) {
            [$kind, $id] = explode(':', $entry) + [null, null];
            if ($kind === 'class') {
                $classIds[] = (int) $id;
            } elseif ($kind === 'section') {
                $sectionIds[] = (int) $id;
            }
        }

        $deleted = 0;

        if ($sectionIds) {
            $deleted += ClassSectionModel::withoutGlobalScope('tenant')
                ->where('tenant_id', $batch->tenant_id)
                ->whereIn('id', $sectionIds)->delete();
        }

        if ($classIds) {
            $deleted += ClassModel::withoutGlobalScope('tenant')
                ->where('tenant_id', $batch->tenant_id)
                ->whereIn('id', $classIds)->delete();
        }

        return $deleted;
    }

    // ── Internals ────────────────────────────────────────────────────────

    private function addSections(ClassModel $class, array $data, string $tenantId): int
    {
        $capacity = (int) ($data['capacity'] ?? 0) ?: null;
        $added = 0;

        foreach ($this->parseSections($data['sections'] ?? '') as $sectionName) {
            $exists = ClassSectionModel::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('class_id', $class->id)
                ->where('is_delete', 0)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($sectionName)])
                ->exists();

            if ($exists) {
                continue;
            }

            $section = ClassSectionModel::create([
                'tenant_id'  => $tenantId,
                'class_id'   => $class->id,
                'name'       => $sectionName,
                'capacity'   => $capacity,
                'status'     => 1,
                'is_delete'  => 0,
                'created_by' => Auth::id(),
            ]);

            $this->createdIds[] = 'section:'.$section->id;
            $added++;
        }

        return $added;
    }

    /** "A, B ,a" → ['A', 'B'] */
    private function parseSections(string $raw): array
    {
        $names = [];

        foreach (explode(',', $raw) as $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }
            $key = mb_strtolower($piece);
            $names[$key] = $names[$key] ?? $piece;
        }

        return array_values($names);
    }
}
