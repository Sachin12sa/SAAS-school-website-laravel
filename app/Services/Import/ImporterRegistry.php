<?php

namespace App\Services\Import;

/**
 * Registry of all entities the central Import Hub can import.
 *
 * Students are handled by the dedicated admission import flow
 * (AdmissionImportController) — the hub detects them and hands over.
 */
class ImporterRegistry
{
    /** @var array<string, class-string<BaseImporter>> */
    private const IMPORTERS = [
        'staff'    => StaffImporter::class,
        'parents'  => ParentImporter::class,
        'books'    => BookImporter::class,
        'classes'  => ClassImporter::class,
        'subjects' => SubjectImporter::class,
    ];

    /** Student headers used only for entity auto-detection */
    public const STUDENT_KEYWORDS = [
        'admission', 'roll', 'father', 'mother', 'student', 'dob', 'class',
    ];

    /** @return array<string, BaseImporter> */
    public function all(): array
    {
        $instances = [];

        foreach (self::IMPORTERS as $type => $class) {
            $instances[$type] = app($class);
        }

        return $instances;
    }

    public function has(string $type): bool
    {
        return isset(self::IMPORTERS[$type]);
    }

    public function get(string $type): BaseImporter
    {
        abort_unless($this->has($type), 404, "Unknown import type: {$type}");

        return app(self::IMPORTERS[$type]);
    }

    /** @return string[] valid entity type keys, students included */
    public function types(): array
    {
        return array_merge(['students'], array_keys(self::IMPORTERS));
    }

    /**
     * Detection candidates for AI / rule-based entity classification.
     *
     * @return array<string, array{label: string, keywords: string[]}>
     */
    public function detectionCandidates(): array
    {
        $candidates = [
            'students' => ['label' => 'Students (admission records)', 'keywords' => self::STUDENT_KEYWORDS],
        ];

        foreach ($this->all() as $type => $importer) {
            $candidates[$type] = [
                'label'    => $importer->label(),
                'keywords' => $importer->detectionKeywords(),
            ];
        }

        return $candidates;
    }
}
