<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeType;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Quick Invoice — create and optionally publish an invoice for one student instantly.
 */
class QuickInvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoiceService) {}

    public function index()
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $sessions  = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes   = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $feeTypes  = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $sessionId = $currentSession?->id;

        return view('tenant.sms.admin.finance.invoices.quick', compact(
            'sessions', 'classes', 'feeTypes', 'sessionId'
        ));
    }

    /**
     * Generate invoice for a single student with selected fee types.
     * Optionally publish immediately.
     */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'student_id'       => 'required|exists:users,id',
            'session_id'       => 'nullable|exists:academic_sessions,id',
            'fee_type_ids'     => 'required|array|min:1',
            'fee_type_ids.*'   => 'exists:fee_types,id',
            'amounts'          => 'nullable|array',
            'amounts.*'        => 'nullable|numeric|min:0',
            'due_date'         => 'nullable|date',
            'publish_now'      => 'nullable|boolean',
        ]);

        $sessionId  = $data['session_id'] ?? AcademicSessionModel::getCurrent()?->id;
        $publishNow = $request->boolean('publish_now');

        try {
            $invoice = DB::transaction(function () use ($data, $sessionId, $publishNow) {
                $inv = $this->invoiceService->createDraft($data['student_id'], $sessionId);

                foreach ($data['fee_type_ids'] as $i => $feeTypeId) {
                    $feeType = FeeType::find($feeTypeId);
                    if (!$feeType) continue;

                    $amount = (isset($data['amounts'][$feeTypeId]) && $data['amounts'][$feeTypeId] !== '')
                        ? (float) $data['amounts'][$feeTypeId]
                        : (float) $feeType->amount;

                    InvoiceLine::create([
                        'fee_invoice_id'  => $inv->id,
                        'fee_type_id'     => $feeType->id,
                        'description'     => $feeType->name,
                        'quantity'        => 1,
                        'unit_amount'     => $amount,
                        'discount_amount' => 0,
                        'net_amount'      => $amount,
                        'sort_order'      => $i,
                        'line_type'       => 'regular',
                    ]);
                }

                $inv->recalculate();

                if ($publishNow && $inv->lines()->count() > 0) {
                    $inv = $this->invoiceService->publish($inv->id);
                }

                return $inv;
            });

            $msg = $publishNow
                ? "Invoice {$invoice->invoice_no} published."
                : "Draft invoice {$invoice->invoice_no} created. Review before publishing.";

            return redirect()->route('admin.finance.invoices.show', $invoice)
                ->with('success', $msg);

        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
