<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\FeeType;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Regenerate Invoices — void existing drafts and regenerate from fee structure.
 */
class RegenerateInvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoiceService) {}

    public function index()
    {
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();

        // Preview: count of invoices by status per session
        $currentSession = AcademicSessionModel::getCurrent();
        $stats = [];
        if ($currentSession) {
            $stats = Invoice::forSession($currentSession->id)
                ->selectRaw('status, COUNT(*) as cnt, SUM(net_amount) as total')
                ->groupBy('status')
                ->get()
                ->keyBy('status');
        }

        return view('tenant.sms.admin.finance.invoices.regenerate', compact('sessions', 'classes', 'stats', 'currentSession'));
    }

    /**
     * Void draft invoices for selected criteria and optionally regenerate from structure.
     */
    public function execute(Request $request)
    {
        $data = $request->validate([
            'session_id'  => 'required|exists:academic_sessions,id',
            'class_id'    => 'nullable|exists:classes,id',
            'action'      => 'required|in:void_drafts,void_and_regenerate',
        ]);

        $sessionId = $data['session_id'];
        $classId   = $data['class_id'] ?? null;
        $action    = $data['action'];

        $query = Invoice::forSession($sessionId)
            ->where('status', 'draft')  // Only void drafts — never touch paid/published
            ->when($classId, fn ($q) => $q->where('class_id', $classId));

        $invoices = $query->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No draft invoices found matching your criteria.');
        }

        $voided = 0;
        $regenerated = 0;

        DB::transaction(function () use ($invoices, $action, $sessionId, &$voided, &$regenerated) {
            foreach ($invoices as $invoice) {
                $studentId = $invoice->student_id;
                $classId   = $invoice->class_id;

                // Void: delete all lines and the invoice itself
                $invoice->lines()->delete();
                $invoice->delete();
                $voided++;

                // Regenerate: create fresh draft from fee structure
                if ($action === 'void_and_regenerate') {
                    try {
                        $newInvoice = $this->invoiceService->createDraft($studentId, $sessionId);

                        $matrixEntries = FeeStructureMatrix::forSession($sessionId)
                            ->forClass($classId)
                            ->whereNull('section_id')
                            ->whereNull('payment_period_id')
                            ->get();

                        $sort = 0;
                        foreach ($matrixEntries as $entry) {
                            $feeType = FeeType::find($entry->fee_type_id);
                            if (!$feeType || $feeType->is_delete) continue;

                            InvoiceLine::create([
                                'fee_invoice_id'  => $newInvoice->id,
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

                        $newInvoice->recalculate();
                        $regenerated++;
                    } catch (\Throwable) {
                        // Skip if regeneration fails
                    }
                }
            }
        });

        $msg = "Voided {$voided} draft invoice(s).";
        if ($regenerated > 0) {
            $msg .= " Regenerated {$regenerated} fresh invoice(s) from fee structure.";
        }

        return redirect()->route('admin.finance.invoices.regenerate')->with('success', $msg);
    }
}
