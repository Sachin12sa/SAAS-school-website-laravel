<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\CreditNote;
use App\Models\Finance\Invoice;
use App\Services\Finance\CreditNoteService;
use Illuminate\Http\Request;

class CreditNoteController extends Controller
{
    public function __construct(private CreditNoteService $service) {}

    public function index()
    {
        $creditNotes = CreditNote::with(['student:id,name,admission_number', 'invoice'])
            ->when(request('status'), fn ($q) => $q->where('status', request('status')))
            ->orderByDesc('created_at')->paginate(25)->withQueryString();

        return view('tenant.sms.admin.finance.credit_notes.index', compact('creditNotes'));
    }

    public function create()
    {
        $invoiceId = request('invoice_id');
        $invoice   = $invoiceId ? Invoice::with('lines.feeType','student')->findOrFail($invoiceId) : null;
        return view('tenant.sms.admin.finance.credit_notes.create', compact('invoice'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fee_invoice_id'      => 'required|exists:fee_invoices_v2,id',
            'amount'              => 'required|numeric|min:0.01',
            'reason'              => 'required|string|max:500',
            'type'                => 'required|in:overbilling,waiver,correction,other',
            'fee_invoice_line_id' => 'nullable|exists:fee_invoice_lines,id',
            'notes'               => 'nullable|string',
        ]);

        try {
            $cn = $this->service->create(
                $data['fee_invoice_id'], $data['amount'], $data['reason'],
                $data['type'], $data['fee_invoice_line_id'] ?? null, $data['notes'] ?? null,
            );
            return redirect()->route('admin.finance.credit-notes.index')
                ->with('success', "Credit Note {$cn->credit_note_no} created. Awaiting approval.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function approve(CreditNote $creditNote)
    {
        try {
            $cn = $this->service->approve($creditNote->id);
            return back()->with('success', "Credit Note {$cn->credit_note_no} approved and applied.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
