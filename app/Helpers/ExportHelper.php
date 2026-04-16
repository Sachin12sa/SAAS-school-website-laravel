<?php

namespace App\Helpers;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\GenericExport;

class ExportHelper
{
    /**
     * Universal download method.
     *
     * Usage in any controller:
     *   return ExportHelper::download($students, $columns, 'students', request('format'));
     *
     * @param  Collection|array  $data      Rows to export
     * @param  array             $columns   ['Name', 'Class', 'Admission No']
     * @param  string            $filename  'students' → students.csv / students.pdf
     * @param  string            $format    csv | excel | pdf | print
     */
    public static function download(
        Collection|array $data,
        array $columns,
        string $filename,
        string $format = 'csv'
    ) {
        $data = collect($data);

        return match(strtolower($format)) {
            'csv'   => self::toCsv($data, $columns, $filename),
            'excel' => self::toExcel($data, $columns, $filename),
            'pdf'   => self::toPdf($data, $columns, $filename),
            'print' => self::toPrint($data, $columns, $filename),
            default => self::toCsv($data, $columns, $filename),
        };
    }

    // ── CSV ──────────────────────────────────────────────────────────
    private static function toCsv(Collection $data, array $columns, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$filename}.csv",
        ];

        $callback = function () use ($data, $columns) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens Nepali characters correctly
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);
            foreach ($data as $row) {
                fputcsv($handle, is_array($row) ? $row : $row->toArray());
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Excel ─────────────────────────────────────────────────────────
    private static function toExcel(Collection $data, array $columns, string $filename)
    {
        return Excel::download(
            new GenericExport($data, $columns),
            "{$filename}.xlsx"
        );
    }

    // ── PDF ───────────────────────────────────────────────────────────
    private static function toPdf(Collection $data, array $columns, string $filename)
    {
        $pdf = Pdf::loadView('exports.generic-table', [
            'data'     => $data,
            'columns'  => $columns,
            'filename' => $filename,
            'school'   => tenant()?->data['name'] ?? 'School',
            'date'     => now()->format('Y-m-d H:i'),
        ]);

        $pdf->setPaper('a4', 'landscape');
        return $pdf->download("{$filename}.pdf");
    }

    // ── Print (HTML page that auto-opens print dialog) ────────────────
    private static function toPrint(Collection $data, array $columns, string $filename)
    {
        return response()->view('exports.print-table', [
            'data'    => $data,
            'columns' => $columns,
            'title'   => ucfirst($filename),
            'school'  => tenant()?->data['name'] ?? 'School',
        ]);
    }
}