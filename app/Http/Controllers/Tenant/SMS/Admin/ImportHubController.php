<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Services\AI\AIImportAnalyzer;
use App\Services\Import\ImporterRegistry;
use App\Services\Import\ImportRunner;
use App\Support\CsvUploadGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Central Import Hub — one place to bulk-import any module's data.
 *
 * Upload a CSV, AI detects what it contains (students / staff / parents /
 * books / classes), maps the columns, and routes it to the right importer.
 * Students hand over to the dedicated admission import flow.
 */
class ImportHubController extends Controller
{
    public function __construct(
        private readonly ImporterRegistry $registry,
    ) {}

    // ── Index ─────────────────────────────────────────────────────────────

    public function index()
    {
        return view('tenant.sms.admin.import-hub.index', [
            'importers' => $this->registry->all(),
            'batches'   => ImportBatch::where('user_id', Auth::id())
                ->latest()->paginate(15),
        ]);
    }

    // ── Store — upload, detect entity, route ─────────────────────────────

    public function store(Request $request, AIImportAnalyzer $analyzer)
    {
        $request->validate([
            'csv_file'    => 'required|file|max:5120|mimes:csv,txt|mimetypes:text/csv,text/plain,application/csv,application/octet-stream',
            'entity_type' => 'required|in:auto,'.implode(',', $this->registry->types()),
        ]);

        $file = $request->file('csv_file');

        // Defence-in-depth: block disguised executables / scripts / binaries.
        if ($reason = CsvUploadGuard::check($file)) {
            return back()->with('error', $reason);
        }

        $tenantId = tenant('id');

        $totalRows = $this->countDataRows($file->getRealPath());
        if ($totalRows === 0) {
            return back()->with('warning', 'The CSV file appears empty or has no data rows.');
        }
        if ($totalRows > CsvUploadGuard::MAX_ROWS) {
            return back()->with('error', 'That file has too many rows ('.number_format($totalRows).'). Please split it into files of '.number_format(CsvUploadGuard::MAX_ROWS).' rows or fewer.');
        }

        $storedPath = $file->store('imports/'.$tenantId, 'local');

        // ── Detect entity type via AI (or keyword fallback) ──────────────
        $entityType = $request->entity_type;
        $detected = false;

        if ($entityType === 'auto') {
            $result = $analyzer->detectEntityType(
                Storage::path($storedPath),
                $this->registry->detectionCandidates()
            );
            $entityType = $result['type'];
            $detected = true;
        }

        // ── Students hand over to the dedicated admission import flow ────
        if ($entityType === 'students') {
            return $this->handOverToStudentImport($storedPath, $file->getClientOriginalName(), $totalRows, $detected);
        }

        $batch = ImportBatch::create([
            'tenant_id'   => $tenantId,
            'user_id'     => Auth::id(),
            'filename'    => $file->getClientOriginalName(),
            'file_path'   => $storedPath,
            'status'      => 'mapping',
            'mode'        => 'bulk',
            'entity_type' => $entityType,
            'total_rows'  => $totalRows,
        ]);

        $label = $this->registry->get($entityType)->label();
        $note = $detected ? "AI detected this file as: {$label}." : "Importing as: {$label}.";

        return redirect()->route('admin.import-hub.review', $batch->id)
            ->with('info', $note.' Review the column mapping before importing.');
    }

    // ── Review — AI column mapping + preview ─────────────────────────────

    public function review(int $id, AIImportAnalyzer $analyzer)
    {
        $batch = ImportBatch::where('id', $id)
            ->where('user_id', Auth::id())
            ->whereIn('status', ['mapping', 'queued'])
            ->firstOrFail();

        $importer = $this->registry->get($batch->entity_type);

        if (! $batch->ai_analysis || ! $batch->column_mapping) {
            $analysis = $analyzer->analyze(
                Storage::path($batch->file_path),
                $importer->systemFields(),
                $importer->fieldAliases(),
                $importer->label()
            );

            $batch->update([
                'column_mapping' => $analysis['column_mapping'],
                'ai_analysis'    => [
                    'headers'     => $analysis['headers'],
                    'preview'     => $analysis['preview'],
                    'issues'      => $analysis['issues'],
                    'suggestions' => $analysis['suggestions'],
                    'ai_used'     => $analysis['ai_used'],
                ],
            ]);
            $batch->refresh();
        }

        return view('tenant.sms.admin.import-hub.review', [
            'batch'        => $batch,
            'importer'     => $importer,
            'systemFields' => $importer->systemFields(),
        ]);
    }

    // ── Confirm — save mapping and run the import ────────────────────────

    public function confirm(Request $request, int $id, ImportRunner $runner)
    {
        $batch = ImportBatch::where('id', $id)
            ->where('user_id', Auth::id())
            ->whereIn('status', ['mapping', 'queued'])
            ->firstOrFail();

        $batch->update([
            'column_mapping'       => $request->input('column_mapping', []),
            'column_map_confirmed' => true,
        ]);
        $batch->refresh();

        $importer = $this->registry->get($batch->entity_type);
        $runner->run($batch, $importer);
        $batch->refresh();

        $msg = "{$importer->label()} import complete — {$batch->processed_rows} imported";
        if ($batch->failed_rows > 0) {
            $msg .= ", {$batch->failed_rows} failed (see batch errors)";
        }

        return redirect()->route('admin.import-hub.index')->with(
            $batch->failed_rows > 0 ? 'warning' : 'success', $msg.'.'
        );
    }

    // ── Rollback ──────────────────────────────────────────────────────────

    public function rollback(int $id)
    {
        // Robust: never 404 on a stale/already-rolled-back batch — show a
        // friendly message instead.
        $batch = ImportBatch::where('id', $id)->where('user_id', Auth::id())->first();

        if (! $batch) {
            return back()->with('error', 'Import not found.');
        }

        if ($batch->status !== 'completed') {
            return back()->with('info', 'This import has already been rolled back.');
        }

        if (! $this->registry->has($batch->entity_type)) {
            // Students are rolled back via the admission import flow.
            return back()->with('error', 'This import type cannot be rolled back from here.');
        }

        $deleted = $this->registry->get($batch->entity_type)->rollback($batch);

        $batch->update([
            'status'         => 'cancelled',
            'processed_rows' => 0,
            'created_ids'    => [],
            'completed_at'   => now(),
        ]);

        return back()->with('success', "Rolled back import — {$deleted} record(s) removed.");
    }

    // ── Cancel ────────────────────────────────────────────────────────────

    public function cancel(int $id)
    {
        $batch = ImportBatch::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        if (in_array($batch->status, ['queued', 'processing', 'mapping'])) {
            $batch->update(['status' => 'cancelled', 'completed_at' => now()]);
        }

        return back()->with('info', 'Import cancelled.');
    }

    // ── Template / demo CSV download ──────────────────────────────────────

    public function template(string $type)
    {
        $importer = $this->registry->get($type);

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$type.'_import_template.csv"',
        ];

        $callback = function () use ($importer) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $importer->templateColumns());
            foreach ($importer->sampleRows() as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Internals ─────────────────────────────────────────────────────────

    /**
     * Create a student batch in bulk mode (scanning class/section pairs the
     * same way AdmissionImportController does) and send the admin into the
     * existing student AI review flow.
     */
    private function handOverToStudentImport(string $storedPath, string $filename, int $totalRows, bool $detected)
    {
        $handle = fopen(Storage::path($storedPath), 'r');
        $header = null;
        $pairs = [];

        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            if ($header === null) {
                $header = array_map('trim', $row);

                continue;
            }
            if (! array_filter(array_map('trim', $row))) {
                continue;
            }

            while (count($row) < count($header)) {
                $row[] = '';
            }
            $data = array_combine($header, array_map('trim', $row));

            $cls = $data['class'] ?? $data['class_id'] ?? '';
            $sec = $data['section'] ?? $data['section_id'] ?? '';

            if ($cls !== '') {
                $key = trim($cls).'|'.trim($sec);
                $pairs[$key] = ['class_raw' => trim($cls), 'section_raw' => trim($sec)];
            }
        }
        fclose($handle);

        $batch = ImportBatch::create([
            'tenant_id'       => tenant('id'),
            'user_id'         => Auth::id(),
            'filename'        => $filename,
            'file_path'       => $storedPath,
            'status'          => 'mapping',
            'mode'            => 'bulk',
            'entity_type'     => 'students',
            'total_rows'      => $totalRows,
            'csv_class_pairs' => array_values($pairs),
        ]);

        $note = $detected ? 'AI detected this file as: Students.' : 'Importing as: Students.';

        return redirect()->route('admin.admission.import.ai-review', $batch->id)
            ->with('info', $note.' Review the column mapping before importing.');
    }

    private function countDataRows(string $path): int
    {
        $handle = fopen($path, 'r');
        $total = 0;
        $isHeader = true;

        while (($row = fgetcsv($handle, 4000, ',')) !== false) {
            if ($isHeader) {
                $isHeader = false;

                continue;
            }
            if (array_filter(array_map('trim', $row))) {
                $total++;
            }
        }
        fclose($handle);

        return $total;
    }
}
