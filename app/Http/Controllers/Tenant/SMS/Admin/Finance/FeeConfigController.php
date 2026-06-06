<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\FeeConfigService;
use Illuminate\Http\Request;

class FeeConfigController extends Controller
{
    public function __construct(private FeeConfigService $configService) {}

    public function index()
    {
        $configs = $this->configService->getAll();

        return view('tenant.sms.admin.finance.config.index', compact('configs'));
    }

    public function update(Request $request)
    {
        $toggleKeys = [
            'enforce_invoice_first',
            'auto_apply_advance_deposits',
            'lock_paid_invoices',
            'allow_advance_overdraft',
            'auto_apply_partial_to_oldest',
        ];

        $textKeys = [
            'invoice_prefix',
            'receipt_prefix',
            'credit_note_prefix',
            'debit_note_prefix',
        ];

        $updates = [];

        foreach ($toggleKeys as $key) {
            $updates[$key] = $request->has($key) ? 'true' : 'false';
        }

        foreach ($textKeys as $key) {
            if ($request->filled($key)) {
                $updates[$key] = $request->input($key);
            }
        }

        $this->configService->updateBulk($updates);

        return redirect()->route('admin.finance.config.index')
            ->with('success', 'Configuration updated successfully.');
    }
}
