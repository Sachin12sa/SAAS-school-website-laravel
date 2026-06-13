<?php

namespace App\Services\Import;

use App\Models\ImportBatch;
use App\Support\CsvUploadGuard;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Runs a confirmed Import Hub batch synchronously: streams the CSV,
 * applies the confirmed column mapping, and feeds rows to the importer.
 */
class ImportRunner
{
    private const MAX_ERRORS_STORED = 50;

    public function run(ImportBatch $batch, BaseImporter $importer): void
    {
        set_time_limit(600);

        $batch->update(['status' => 'processing']);

        $mapping = $batch->column_mapping ?? [];
        $required = $importer->requiredFields();
        $processed = $failed = 0;
        $errors = [];

        $path = Storage::path($batch->file_path);
        $handle = fopen($path, 'r');

        if (! $handle) {
            $batch->update(['status' => 'failed', 'errors' => ['Could not read the uploaded file.']]);

            return;
        }

        $isHeader = true;
        $rowNum = 1;

        while (($row = fgetcsv($handle, 4000, ',')) !== false) {
            if ($isHeader) {
                $isHeader = false;

                continue;
            }
            $rowNum++;

            if (! array_filter(array_map('trim', $row))) {
                continue; // blank line
            }

            // Apply column mapping: index => field (neutralising any
            // spreadsheet-formula injection in the cell values).
            $data = [];
            foreach ($mapping as $idx => $field) {
                if ($field === 'skip' || $field === '' || $field === null) {
                    continue;
                }
                $data[$field] = CsvUploadGuard::sanitizeCell(trim($row[(int) $idx] ?? ''));
            }

            $missing = array_filter($required, fn ($f) => trim($data[$f] ?? '') === '');
            if ($missing) {
                $failed++;
                if (count($errors) < self::MAX_ERRORS_STORED) {
                    $errors[] = "Row {$rowNum}: missing required ".implode(', ', $missing);
                }

                continue;
            }

            try {
                $error = $importer->importRow($data, $batch);
            } catch (\Throwable $e) {
                Log::warning("ImportHub batch #{$batch->id} row {$rowNum} failed", ['error' => $e->getMessage()]);
                $error = 'Unexpected error: '.$e->getMessage();
            }

            if ($error === null) {
                $processed++;
            } else {
                $failed++;
                if (count($errors) < self::MAX_ERRORS_STORED) {
                    $errors[] = "Row {$rowNum}: {$error}";
                }
            }
        }

        fclose($handle);

        $batch->update([
            'status'         => 'completed',
            'processed_rows' => $processed,
            'failed_rows'    => $failed,
            'errors'         => $errors,
            'created_ids'    => $importer->createdIds(),
            'completed_at'   => now(),
        ]);
    }
}
