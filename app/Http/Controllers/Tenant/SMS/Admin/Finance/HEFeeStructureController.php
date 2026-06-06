<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\FeeType;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Higher-Education Fee Structure.
 *
 * Mirrors the school FeeStructureController but scopes fees to
 * Program + Program Level (semester/year) instead of Class + Section.
 */
class HEFeeStructureController extends Controller
{
    public function __construct(private InvoiceService $invoiceService) {}

    // ── Fee matrix: pick Program → Level, set amounts ────────────────────────

    public function index()
    {
        $currentSession    = AcademicSessionModel::getCurrent();
        $sessionId         = (int) request('session_id', $currentSession?->id);
        $selectedProgramId = (int) request('program_id', 0);
        $selectedLevelId   = (int) request('level_id', 0);

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $programs = Program::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        // HE fee types only (or general academic types usable across both)
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)
            ->orderBy('name')->get();

        $levels = collect();
        $selectedProgramName = '';
        $selectedLevelLabel  = '';

        if ($selectedProgramId) {
            $program = $programs->firstWhere('id', $selectedProgramId);
            $selectedProgramName = $program?->name ?? '';
            $levels = ProgramLevel::where('program_id', $selectedProgramId)
                ->where('status', 1)
                ->orderBy('level_number')
                ->get();
            if ($selectedLevelId) {
                $selectedLevelLabel = $levels->firstWhere('id', $selectedLevelId)?->label ?? '';
            }
        }

        // Load existing amounts for program + level
        $matrixData  = [];
        $enabledFees = [];
        if ($sessionId && $selectedProgramId) {
            FeeStructureMatrix::forSession($sessionId)
                ->forProgram($selectedProgramId)
                ->when($selectedLevelId,
                    fn ($q) => $q->where('program_level_id', $selectedLevelId),
                    fn ($q) => $q->whereNull('program_level_id'))
                ->get()
                ->each(function ($e) use (&$matrixData, &$enabledFees) {
                    $matrixData[$e->fee_type_id]  = $e->amount;
                    $enabledFees[$e->fee_type_id] = true;
                });
        }

        // Enrollment counts per level (for the dropdown labels)
        $levelCounts = ProgramEnrollment::where('program_id', $selectedProgramId ?: 0)
            ->where('status', 'active')
            ->count();

        return view('tenant.sms.admin.finance.he_fee_structure.matrix', compact(
            'sessions', 'sessionId', 'programs', 'feeTypes', 'levels',
            'selectedProgramId', 'selectedLevelId',
            'selectedProgramName', 'selectedLevelLabel',
            'matrixData', 'enabledFees', 'levelCounts'
        ));
    }

    public function save(Request $request)
    {
        $sessionId  = (int) $request->input('session_id');
        $programId  = (int) $request->input('program_id');
        $levelId    = (int) $request->input('level_id') ?: null;
        $enabledIds = array_keys($request->input('enabled', []));
        $amounts    = $request->input('amounts', []);
        $applyAll   = array_keys($request->input('apply_all_levels', []));

        $allLevelIds = ProgramLevel::where('program_id', $programId)->pluck('id')->toArray();
        $saved = 0;

        DB::transaction(function () use (
            $sessionId, $programId, $levelId, $enabledIds, $amounts, $applyAll, $allLevelIds, &$saved
        ) {
            // Clear existing entries for this program+level scope
            FeeStructureMatrix::where('academic_session_id', $sessionId)
                ->where('program_id', $programId)
                ->when($levelId,
                    fn ($q) => $q->where('program_level_id', $levelId),
                    fn ($q) => $q->whereNull('program_level_id'))
                ->delete();

            foreach ($enabledIds as $feeTypeId) {
                $amount = isset($amounts[$feeTypeId]) && $amounts[$feeTypeId] !== ''
                    ? round((float) $amounts[$feeTypeId], 2)
                    : (float) (FeeType::find($feeTypeId)?->amount ?? 0);

                FeeStructureMatrix::create([
                    'fee_type_id'         => $feeTypeId,
                    'class_id'            => null,
                    'section_id'          => null,
                    'program_id'          => $programId,
                    'program_level_id'    => $levelId,
                    'academic_session_id' => $sessionId,
                    'payment_period_id'   => null,
                    'amount'              => $amount,
                ]);
                $saved++;

                // "Apply to all levels/semesters" of this program
                if (in_array($feeTypeId, $applyAll)) {
                    foreach ($allLevelIds as $lid) {
                        if ($lid == $levelId) continue;
                        FeeStructureMatrix::updateOrCreate(
                            [
                                'fee_type_id'         => $feeTypeId,
                                'program_id'          => $programId,
                                'program_level_id'    => $lid,
                                'class_id'            => null,
                                'section_id'          => null,
                                'academic_session_id' => $sessionId,
                                'payment_period_id'   => null,
                            ],
                            ['amount' => $amount]
                        );
                        $saved++;
                    }
                }
            }
        });

        return redirect()->route('admin.finance.he-fee-structure.index', [
            'session_id' => $sessionId,
            'program_id' => $programId,
            'level_id'   => $levelId,
        ])->with('success', "Higher-Ed fee structure saved ({$saved} entries).");
    }

    // ── Invoice generation hub for HE students ───────────────────────────────

    public function invoiceHub()
    {
        $currentSession    = AcademicSessionModel::getCurrent();
        $sessionId         = (int) request('session_id', $currentSession?->id);
        $selectedProgramId = (int) request('program_id', 0);
        $selectedLevelId   = (int) request('level_id', 0);

        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $programs = Program::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        $levels   = collect();
        $students = collect();

        if ($selectedProgramId) {
            $levels = ProgramLevel::where('program_id', $selectedProgramId)
                ->where('status', 1)->orderBy('level_number')->get();

            // Enrolled students in this program (optionally filtered by current level)
            $students = ProgramEnrollment::with(['student:id,name,admission_number', 'batch:id,name'])
                ->where('program_id', $selectedProgramId)
                ->where('status', 'active')
                ->get();
        }

        // Fee preview for the selected program/level
        $matrixData = [];
        if ($sessionId && $selectedProgramId) {
            FeeStructureMatrix::forSession($sessionId)
                ->forProgram($selectedProgramId)
                ->when($selectedLevelId,
                    fn ($q) => $q->where('program_level_id', $selectedLevelId),
                    fn ($q) => $q->whereNull('program_level_id'))
                ->with('feeType:id,name,amount')
                ->get()
                ->each(fn ($e) => $matrixData[$e->fee_type_id] = [
                    'name'   => $e->feeType?->name,
                    'amount' => $e->amount,
                ]);
        }

        return view('tenant.sms.admin.finance.he_fee_structure.invoice_hub', compact(
            'sessions', 'sessionId', 'programs', 'levels', 'students',
            'selectedProgramId', 'selectedLevelId', 'matrixData'
        ));
    }

    public function bulkGenerate(Request $request)
    {
        $data = $request->validate([
            'student_ids'      => 'required|array|min:1',
            'student_ids.*'    => 'exists:users,id',
            'session_id'       => 'required|exists:academic_sessions,id',
            'program_id'       => 'required|exists:programs,id',
            'program_level_id' => 'nullable|exists:program_levels,id',
            'due_date'         => 'nullable|date',
        ]);

        $sessionId = (int) $data['session_id'];
        $programId = (int) $data['program_id'];
        $levelId   = $data['program_level_id'] ?? null;
        $dueDate   = $data['due_date'] ?? null;

        // Fetch the fee structure once (program + level)
        $matrixEntries = FeeStructureMatrix::forSession($sessionId)
            ->forProgram($programId)
            ->when($levelId,
                fn ($q) => $q->where('program_level_id', $levelId),
                fn ($q) => $q->whereNull('program_level_id'))
            ->with('feeType')
            ->get();

        if ($matrixEntries->isEmpty()) {
            return back()->with('error', 'No fee structure defined for this program/level. Set it up first.');
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($data, $sessionId, $matrixEntries, $dueDate, &$created, &$skipped) {
            foreach ($data['student_ids'] as $studentId) {
                $exists = Invoice::forStudent($studentId)
                    ->forSession($sessionId)
                    ->where('status', 'draft')
                    ->exists();
                if ($exists) { $skipped++; continue; }

                $invoice = $this->invoiceService->createDraft($studentId, $sessionId);
                if ($dueDate) $invoice->update(['due_date' => $dueDate]);

                $sort = 0;
                foreach ($matrixEntries as $entry) {
                    $feeType = $entry->feeType;
                    if (!$feeType || $feeType->is_delete) continue;
                    InvoiceLine::create([
                        'fee_invoice_id'  => $invoice->id,
                        'fee_type_id'     => $feeType->id,
                        'description'     => $feeType->name,
                        'quantity'        => 1,
                        'unit_amount'     => (float) $entry->amount,
                        'discount_amount' => 0,
                        'net_amount'      => (float) $entry->amount,
                        'sort_order'      => $sort++,
                        'line_type'       => 'regular',
                    ]);
                }
                $invoice->recalculate();
                $created++;
            }
        });

        return redirect()->route('admin.finance.invoices.index')
            ->with('success', "Generated {$created} HE invoice(s). Skipped {$skipped} (already had a draft).");
    }
}
