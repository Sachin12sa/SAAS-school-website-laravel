<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\DebitNote;
use App\Models\Finance\Invoice;
use App\Models\FeeType;
use App\Services\Finance\DebitNoteService;
use Illuminate\Http\Request;

class DebitNoteController extends Controller
{
    public function __construct(private DebitNoteService $service) {}

    public function index()
    {
        $debitNotes = DebitNote::with(['student:id,name,admission_number', 'invoice', 'feeType'])
            ->when(request('status'), fn ($q) => $q->where('status', request('status')))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();

        return view('tenant.sms.admin.finance.debit_notes.index', compact('debitNotes'));
    }

    public function create()
    {
        $invoiceId = request('invoice_id');
        $invoice   = $invoiceId ? Invoice::with('student')->findOrFail($invoiceId) : null;
        $feeTypes  = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.debit_notes.create', compact('invoice', 'feeTypes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fee_invoice_id' => 'required|exists:fee_invoices_v2,id',
            'amount'         => 'required|numeric|min:0.01',
            'description'    => 'required|string|max:255',
            'reason'         => 'required|string|max:500',
            'fee_type_id'    => 'nullable|exists:fee_types,id',
        ]);

        try {
            $dn = $this->service->create(
                $data['fee_invoice_id'], $data['amount'],
                $data['description'], $data['reason'], $data['fee_type_id'] ?? null,
            );
            return redirect()->route('admin.finance.debit-notes.index')
                ->with('success', "Debit Note {$dn->debit_note_no} created. Awaiting approval.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function approve(DebitNote $debitNote)
    {
        try {
            $dn = $this->service->approve($debitNote->id);
            return back()->with('success', "Debit Note {$dn->debit_note_no} approved and applied to invoice.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
