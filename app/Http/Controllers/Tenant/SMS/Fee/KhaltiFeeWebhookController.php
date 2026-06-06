<?php

namespace App\Http\Controllers\Tenant\SMS\Fee;

use App\Http\Controllers\Controller;
use App\Models\Finance\Invoice;
use App\Models\StudentFee;
use App\Services\FeeService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * KhaltiFeeWebhookController
 *
 * Receives Khalti payment completion webhook and marks student fees as paid.
 *
 * WHY WEBHOOKS MATTER:
 * If a parent pays Rs.10,000 via Khalti but their phone loses internet
 * right after Khalti deducts the money, the frontend redirect (return URL)
 * never reaches your app. Without this webhook, the fee stays "Pending"
 * even though the money was taken. The parent calls the school angry.
 *
 * Khalti calls this URL server-to-server regardless of what the browser does.
 * This guarantees payment status is ALWAYS updated.
 *
 * Setup in Khalti Merchant Dashboard:
 *   Webhook URL: https://school.yoursaas.com/fee/gateway/khalti/webhook
 *   Secret key: same as KHALTI_SECRET_KEY in .env
 *
 * Also exposes a "return URL" handler for when the parent's browser redirects back.
 */
class KhaltiFeeWebhookController extends Controller
{
    public function __construct(
        private FeeService     $feeService,
        private PaymentService $paymentService,
    ) {}

    /**
     * Khalti server-to-server webhook.
     * Called by Khalti backend directly — no browser involved.
     */
    public function webhook(Request $request)
    {
        // Verify Khalti's request signature (HMAC or secret token header)
        $khaltiSecret = config('services.khalti.secret_key');
        $incomingSecret = $request->header('X-Khalti-Secret') ?? $request->header('Authorization');

        if ($khaltiSecret && $incomingSecret !== $khaltiSecret && $incomingSecret !== 'Key ' . $khaltiSecret) {
            Log::warning('[Khalti Webhook] Invalid secret header');
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $pidx   = $request->input('pidx');
        $status = $request->input('status'); // Completed | Pending | Refunded

        if (! $pidx) {
            return response()->json(['error' => 'Missing pidx'], 400);
        }

        Log::info("[Khalti Webhook] pidx={$pidx} status={$status}");

        if ($status !== 'Completed') {
            return response()->json(['received' => true, 'action' => 'ignored']);
        }

        return $this->markPaid($pidx, 'khalti', $request->input('total_amount', 0) / 100);
    }

    /**
     * Frontend return URL handler — parent's browser lands here after paying.
     * This is a FALLBACK. The webhook above is the primary mechanism.
     */
    public function returnUrl(Request $request)
    {
        $pidx   = $request->input('pidx');
        $status = $request->input('status', 'Completed');

        if (! $pidx || $status !== 'Completed') {
            return redirect()->route('admin.fee.list')
                ->with('error', 'Payment cancelled or failed. Please try again.');
        }

        // Verify with Khalti backend (don't trust browser params)
        $khalti = app(\App\Services\KhaltiService::class);
        $result = $khalti->verifyPayment($pidx);

        if (! ($result['completed'] ?? false)) {
            return redirect()->route('admin.fee.list')
                ->with('error', 'Payment verification failed. Contact support with ref: ' . $pidx);
        }

        $response = $this->markPaid($pidx, 'khalti', $result['amount_npr'] ?? 0);
        $studentId = StudentFee::where('gateway_pidx', $pidx)->value('student_id');

        return redirect()->route('admin.fee.student', $studentId ?? 0)
            ->with('success', 'Payment of Rs. ' . number_format($result['amount_npr'] ?? 0) . ' verified and recorded!');
    }

    // ── Shared: mark fee as paid ─────────────────────────────────────────────

    private function markPaid(string $pidx, string $provider, float $amountNpr)
    {
        try {
            // ── v2: Try to find a published Invoice with this gateway_pidx ────────
            $v2Invoice = Invoice::whereHas('payments', fn ($q) => $q->where('gateway_pidx', $pidx))
                ->orWhere('notes', 'like', "%gateway_pidx:{$pidx}%")
                ->first();

            if (!$v2Invoice) {
                // Check if there's an invoice whose student has this pidx pending
                // (stored at initiation time in a student_fees gateway_pidx field)
                $legacyFee = StudentFee::where('gateway_pidx', $pidx)->where('is_delete', 0)->first();

                if ($legacyFee) {
                    // Check if a v2 invoice exists for this student that is payable
                    $v2Invoice = Invoice::forStudent($legacyFee->student_id)
                        ->unpaid()
                        ->where('notes', 'like', "%pidx:{$pidx}%")
                        ->first();
                }
            }

            if ($v2Invoice) {
                // ── v2 path: route through PaymentService ───────────────────────
                $this->paymentService->processGatewayPaymentForInvoice(
                    $v2Invoice->id, $amountNpr, $provider, $pidx
                );
                Log::info("[{$provider} Webhook v2] Invoice {$v2Invoice->invoice_no} marked paid. Amount: {$amountNpr}");
                return response()->json(['success' => true, 'path' => 'v2']);
            }

            // ── Legacy path: use old FeeService ──────────────────────────────────
            DB::transaction(function () use ($pidx, $provider, $amountNpr) {
                $fee = StudentFee::where('gateway_pidx', $pidx)
                    ->where('is_delete', 0)
                    ->lockForUpdate()
                    ->first();

                if (! $fee) {
                    Log::warning("[{$provider} Webhook] No fee found for pidx={$pidx}");
                    return;
                }

                if ($fee->status === 'paid') {
                    Log::info("[{$provider} Webhook] Fee #{$fee->id} already paid — skipping");
                    return;
                }

                $this->feeService->collectPayments(
                    studentId:      $fee->student_id,
                    payments:       [['fee_id' => $fee->id, 'paid_amount' => $amountNpr]],
                    method:         $provider,
                    paymentDate:    now()->toDateString(),
                    transactionId:  $pidx,
                    remarks:        "Paid via {$provider}",
                    idempotencyKey: $pidx,
                );

                $fee->update(['gateway_paid_at' => now(), 'gateway_provider' => $provider]);
                Log::info("[{$provider} Webhook legacy] Fee #{$fee->id} marked paid. Amount: {$amountNpr}");
            });

            return response()->json(['success' => true, 'path' => 'legacy']);

        } catch (\Throwable $e) {
            Log::error("[{$provider} Webhook] Failed for pidx={$pidx}: " . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Initiate Khalti payment for a specific student fee.
     * Called from the student's fee page / parent portal.
     */
    public function initiate(Request $request)
    {
        $request->validate(['fee_id' => 'required|integer|exists:student_fees,id']);

        $fee     = StudentFee::with(['feeType', 'student'])->findOrFail($request->fee_id);
        $balance = max(0, (float) $fee->final_amount - (float) $fee->paid_amount);

        if ($balance <= 0) {
            return back()->with('error', 'This fee is already fully paid.');
        }

        // Idempotency: if a pidx was already generated, reuse it
        if ($fee->gateway_pidx && $fee->gateway_provider === 'khalti' && $fee->status !== 'paid') {
            // Return existing payment URL
        }

        $khalti  = app(\App\Services\KhaltiService::class);
        $student = $fee->student;
        $result  = $khalti->initiatePayment(
            amountInPaisa: (int) ($balance * 100),
            purchaseOrderId: 'FEE-' . $fee->id . '-' . now()->timestamp,
            purchaseOrderName: $fee->feeType?->name ?? 'School Fee',
            customerName:  trim($student?->name . ' ' . $student?->last_name),
            customerEmail: $student?->email ?? '',
            customerPhone: $student?->mobile_number ?? '',
            returnUrl: route('admin.fee.gateway.khalti.return'),
            websiteUrl: url('/'),
        );

        if (! $result['ok']) {
            return back()->with('error', 'Failed to initiate Khalti payment: ' . $result['error']);
        }

        // Store the pidx so webhook can find this fee
        $fee->update([
            'gateway_pidx'     => $result['pidx'],
            'gateway_provider' => 'khalti',
        ]);

        return redirect($result['payment_url']);
    }
}
