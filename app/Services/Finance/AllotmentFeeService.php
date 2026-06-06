<?php

namespace App\Services\Finance;

use App\Models\AcademicSessionModel;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AllotmentFeeService
 *
 * Automatically adds fee lines to a student's current draft invoice
 * when they are assigned to a hostel, bus, or coaching center.
 *
 * Called from HostelAllotmentController, BusAllotmentController, etc.
 * after a successful allotment save.
 *
 * If the student has no draft invoice for the current session,
 * a new draft is created for them.
 */
class AllotmentFeeService
{
    public function __construct(private InvoiceService $invoiceService) {}

    /**
     * Add hostel fee to student's current invoice.
     * Called when a hostel allotment is created/activated.
     *
     * @param  int     $studentId
     * @param  float   $monthlyFee    From room->monthly_fee
     * @param  string  $hostelName    For the description
     * @param  string  $roomNo        For the description
     */
    public function addHostelFee(int $studentId, float $monthlyFee, string $hostelName = 'Hostel', string $roomNo = ''): bool
    {
        if ($monthlyFee <= 0) return false;

        $description = 'Hostel Fee — ' . $hostelName . ($roomNo ? " (Room {$roomNo})" : '');
        return $this->addFeeToInvoice($studentId, $description, $monthlyFee, 'hostel');
    }

    /**
     * Add transport fee to student's current invoice.
     * Called when a bus allotment is created/activated.
     */
    public function addTransportFee(int $studentId, float $monthlyFee, string $stopOrRouteName = 'Transport'): bool
    {
        if ($monthlyFee <= 0) return false;

        $description = 'Transport Fee — ' . $stopOrRouteName;
        return $this->addFeeToInvoice($studentId, $description, $monthlyFee, 'transport');
    }

    /**
     * Add coaching fee to student's current invoice.
     */
    public function addCoachingFee(int $studentId, float $monthlyFee, string $coachingType = 'Coaching'): bool
    {
        if ($monthlyFee <= 0) return false;

        $description = 'Coaching Fee — ' . ucfirst($coachingType);
        return $this->addFeeToInvoice($studentId, $description, $monthlyFee, 'coaching');
    }

    // ── Core: find or create invoice and add the line ────────────────────────

    private function addFeeToInvoice(int $studentId, string $description, float $amount, string $category): bool
    {
        try {
            $session = AcademicSessionModel::getCurrent();
            if (!$session) return false;

            DB::transaction(function () use ($studentId, $description, $amount, $session) {
                // Find existing draft invoice for this session
                $invoice = Invoice::forStudent($studentId)
                    ->forSession($session->id)
                    ->where('status', 'draft')
                    ->first();

                // If no draft exists, create one
                if (!$invoice) {
                    $invoice = $this->invoiceService->createDraft($studentId, $session->id);
                }

                // Check if this exact fee description already exists on the invoice
                $alreadyHas = $invoice->lines()
                    ->where('description', $description)
                    ->exists();

                if ($alreadyHas) return; // Don't duplicate

                // Add the fee line
                InvoiceLine::create([
                    'fee_invoice_id'  => $invoice->id,
                    'fee_type_id'     => null,
                    'description'     => $description,
                    'quantity'        => 1,
                    'unit_amount'     => $amount,
                    'discount_amount' => 0,
                    'net_amount'      => $amount,
                    'sort_order'      => ($invoice->lines()->max('sort_order') ?? 0) + 1,
                    'line_type'       => 'additional',
                ]);

                $invoice->recalculate();
            });

            return true;

        } catch (\Throwable $e) {
            Log::error("[AllotmentFeeService] Failed for student #{$studentId}: " . $e->getMessage());
            return false;
        }
    }
}
