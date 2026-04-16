<?php

namespace App\Traits;

use App\Helpers\ExportHelper;

/**
 * Add to any SMS controller to get a free export() route.
 *
 * Controller must implement:
 *   protected function getExportData(): Collection  — the rows
 *   protected function exportColumns(): array       — ['Name','Class',...]
 *   protected function exportFilename(): string     — 'students'
 *
 * Then just add 1 route:
 *   Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
 */
trait Exportable
{
    public function export()
    {
        $data     = $this->getExportData();
        $columns  = $this->exportColumns();
        $filename = $this->exportFilename();
        $format   = request('format', 'csv');

        return ExportHelper::download($data, $columns, $filename, $format);
    }
}