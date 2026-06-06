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
        // Allow controllers to add a pre-export guard (e.g. block teachers)
        if (method_exists($this, 'beforeExport')) {
            $this->beforeExport();
        }

        // If specific IDs were posted, pass them to getExportData
        $ids      = request()->input('ids', []);
        $data     = $this->getExportData($ids);
        $columns  = $this->exportColumns();
        $filename = $this->exportFilename();
        $format   = request('format', 'csv');

        if (empty($data) || (is_countable($data) && count($data) === 0)) {
            return back()->with('error', 'No students selected to export.');
        }

        return ExportHelper::download($data, $columns, $filename, $format);
    }
}