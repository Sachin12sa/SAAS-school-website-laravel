<?php

namespace App\Console\Commands;

use App\Models\Finance\FeeConfig;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\Finance\Payment;
use App\Models\FeePayment;
use App\Models\StudentFee;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * fee:migrate-to-v2
 *
 * Converts existing student_fees + fee_payments (legacy) into
 * fee_invoices_v2 + fee_invoice_lines + fee_payments_v2 (enterprise v2).
 *
 * Safe to run multiple times — skips student_fees that already have
 * a v2 invoice linked (via a note tag we inject).
 *
 * Usage:
 *   php artisan fee:migrate-to-v2
 *   php artisan fee:migrate-to-v2 --tenant=af2d6564-...
 *   php artisan fee:migrate-to-v2 --dry-run
 */
class MigrateFeesToV2 extends Command
{
    protected $signature = 'fee:migrate-to-v2
        {--tenant= : Migrate a specific tenant only}
        {--dry-run : Preview what would be migrated without writing}';

    protected $description = 'Backfill existing student_fees into the v2 invoice & payment system';

    private bool $dry = false;
    private array $summary = ['invoices' => 0, 'payments' => 0, 'skipped' => 0, 'tenants' => 0];

    public function handle(): int
    {
        $this->dry = (bool) $this->option('dry-run');

        if ($this->dry) {
            $this->warn('DRY RUN — nothing will be written to the database.');
        }

        $tenantId = $this->option('tenant');
        $tenants  = $tenantId
            ? Tenant::where('id', $tenantId)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return 1;
        }

        $bar = $this->output->createProgressBar($tenants->count());
        $bar->start();

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);
            $this->migrateTenant($tenant);
            $this->summary['tenants']++;
            tenancy()->end();
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(
            ['Metric', 'Count'],
            [
                ['Tenants processed',      $this->summary['tenants']],
                ['Invoices created',        $this->summary['invoices']],
                ['Payments migrated',       $this->summary['payments']],
                ['student_fees skipped',    $this->summary['skipped']],
            ]
        );

        if ($this->dry) {
            $this->warn('DRY RUN complete — no data was written.');
        } else {
            $this->info('Migration complete.');
        }

        return 0;
    }

    private function migrateTenant(Tenant $tenant): void
    {
        // Get all paid/partial student_fees that don't yet have a v2 migration tag
        $fees = StudentFee::with(['feeType', 'payments'])
            ->where('is_delete', 0)
            ->whereIn('status', ['paid', 'partial'])
            ->where('paid_amount', '>', 0)
            ->where(fn ($q) => $q
                ->whereNull('remarks')
                ->orWhere('remarks', 'not like', '%[v2-migrated]%')
            )
            ->get();

        foreach ($fees as $fee) {
            // Skip if this fee has already been migrated
            if (str_contains((string)$fee->remarks, '[v2-migrated]')) {
                $this->summary['skipped']++;
                continue;
            }

            if (!$this->dry) {
                DB::transaction(function () use ($fee) {
                    $this->migrateFee($fee);
                });
            } else {
                $this->line("  [DRY] Would migrate student_fee #{$fee->id} → Invoice for student #{$fee->student_id}");
            }
        }
    }

    private function migrateFee(StudentFee $fee): void
    {
        // Find or get fiscal year / session context
        $prefix = FeeConfig::get('invoice_prefix', 'INV');
        $year   = now()->format('Y');
        $seq    = (Invoice::withoutGlobalScope('tenant')->max('id') ?? 0) + 1;
        $invoiceNo = "{$prefix}-LEGACY-{$year}-" . str_pad($seq, 5, '0', STR_PAD_LEFT);

        // Create the v2 Invoice (published, representing the historical bill)
        $invoice = Invoice::create([
            'invoice_no'          => $invoiceNo,
            'student_id'          => $fee->student_id,
            'class_id'            => $fee->class_id,
            'academic_session_id' => $fee->academic_session_id,
            'status'              => (float)$fee->paid_amount >= (float)$fee->final_amount ? 'paid' : 'partial',
            'subtotal'            => $fee->amount,
            'discount_total'      => round((float)$fee->amount - (float)$fee->final_amount, 2),
            'net_amount'          => $fee->final_amount,
            'paid_amount'         => $fee->paid_amount,
            'balance'             => max(0, round((float)$fee->final_amount - (float)$fee->paid_amount, 2)),
            'published_at'        => $fee->created_at,
            'is_locked'           => true,
            'notes'               => '[Migrated from legacy student_fee #' . $fee->id . ']',
            'created_by'          => $fee->created_by,
        ]);

        // Create the v2 InvoiceLine
        InvoiceLine::create([
            'fee_invoice_id'  => $invoice->id,
            'fee_type_id'     => $fee->fee_type_id,
            'description'     => $fee->feeType?->name ?? 'Fee',
            'quantity'        => 1,
            'unit_amount'     => $fee->amount,
            'discount_amount' => round((float)$fee->amount - (float)$fee->final_amount, 2),
            'net_amount'      => $fee->final_amount,
            'sort_order'      => 0,
            'line_type'       => 'regular',
        ]);

        // Migrate each legacy payment into fee_payments_v2
        $prefix = FeeConfig::get('receipt_prefix', 'RCPT');
        foreach ($fee->payments as $lp) {
            if (str_contains((string)$lp->notes, '[v2-migrated]')) {
                continue;
            }

            $receiptNo = $lp->receipt_no ?? ("{$prefix}-LEGACY-" . str_pad($lp->id, 6, '0', STR_PAD_LEFT));

            Payment::create([
                'receipt_no'         => $receiptNo,
                'fee_invoice_id'     => $invoice->id,
                'student_id'         => $fee->student_id,
                'amount'             => $lp->amount,
                'payment_method_key' => $lp->payment_method ?? 'cash',
                'transaction_reference' => $lp->transaction_id,
                'notes'              => '[Migrated from legacy fee_payment #' . $lp->id . ']',
                'collected_by'       => $lp->collected_by,
                'payment_date'       => $lp->payment_date ?? $lp->created_at->toDateString(),
            ]);

            // Tag legacy payment as migrated
            $lp->update(['notes' => trim(($lp->notes ?? '') . ' [v2-migrated]')]);
            $this->summary['payments']++;
        }

        // Tag legacy fee as migrated
        $fee->update(['remarks' => trim(($fee->remarks ?? '') . " [v2-migrated:inv:{$invoice->id}]")]);
        $this->summary['invoices']++;
    }
}
