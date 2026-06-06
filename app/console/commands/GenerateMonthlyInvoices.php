<?php

namespace App\Console\Commands;

use App\Helpers\NepaliCalendar;
use App\Models\AcademicSessionModel;
use App\Models\Finance\FeeStructureMatrix;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceLine;
use App\Models\Finance\PaymentPeriod;
use App\Models\FeeType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * finance:generate-monthly-invoices
 *
 * Automatically generates draft invoices for all active students
 * in all active tenants for the current billing period.
 *
 * What it does:
 *   → Detects current Nepali month (B.S.)
 *   → Finds the matching PaymentPeriod (e.g. "Jestha")
 *   → For each student: creates a draft invoice with:
 *       - All MONTHLY recurring fees from the fee structure matrix
 *       - YEARLY recurring fees only in the FIRST month of the academic year (Baisakh)
 *   → Skips students who already have an invoice for this period/session
 *
 * Usage:
 *   php artisan finance:generate-monthly-invoices
 *   php artisan finance:generate-monthly-invoices --tenant=UUID
 *   php artisan finance:generate-monthly-invoices --month=3     (Ashadh = BS month 3 internally)
 *   php artisan finance:generate-monthly-invoices --dry-run
 *
 * Schedule (add to routes/console.php or App\Console\Kernel):
 *   $schedule->command('finance:generate-monthly-invoices')->monthlyOn(1, '06:00');
 */
class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'finance:generate-monthly-invoices
        {--tenant=     : Run for a specific tenant UUID only}
        {--month=      : Override BS month number (1-12). Defaults to current month}
        {--dry-run     : Preview without creating any invoices}';

    protected $description = 'Auto-generate monthly draft invoices for all active students in all tenants';

    // ── Counters ────────────────────────────────────────────────────────────
    private int $totalCreated  = 0;
    private int $totalSkipped  = 0;
    private int $totalErrors   = 0;
    private int $tenantsRun    = 0;

    public function handle(): int
    {
        $isDry     = $this->option('dry-run');
        $tenantOpt = $this->option('tenant');
        $monthOpt  = $this->option('month');

        // ── Detect current BS month ─────────────────────────────────────────
        $bsToday    = NepaliCalendar::adToBs(now());
        $bsYear     = $bsToday['year'];
        $bsMonth    = $monthOpt ? (int) $monthOpt : (int) ($bsToday['month'] ?? 1);
        $bsMonthName= NepaliCalendar::monthNames()[$bsMonth] ?? "Month {$bsMonth}";

        $this->newLine();
        $this->line("  <fg=cyan>┌──────────────────────────────────────────────────┐</>");
        $this->line("  <fg=cyan>│  finance:generate-monthly-invoices               │</>");
        $this->line("  <fg=cyan>│</> <fg=white>B.S. Month:</> <fg=yellow>{$bsYear} {$bsMonthName} (Month #{$bsMonth})</>       <fg=cyan>│</>");
        $this->line("  <fg=cyan>│</> <fg=white>Mode:</> " . ($isDry ? '<fg=yellow>DRY RUN — no data saved</>' : '<fg=green>LIVE — will create invoices</>') . "  <fg=cyan>│</>");
        $this->line("  <fg=cyan>└──────────────────────────────────────────────────┘</>");
        $this->newLine();

        if ($isDry) {
            $this->warn('  DRY RUN active — no invoices will be created.');
            $this->newLine();
        }

        // ── Get tenants to process ──────────────────────────────────────────
        $tenants = $tenantOpt
            ? Tenant::where('id', $tenantOpt)->get()
            : Tenant::where('status', 'active')->get();

        if ($tenants->isEmpty()) {
            $this->error('No active tenants found.');
            return 1;
        }

        $bar = $this->output->createProgressBar($tenants->count());
        $bar->start();

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $this->processTenant($tenant, $bsMonth, $bsYear, $bsMonthName, $isDry);
                $this->tenantsRun++;
            } catch (\Throwable $e) {
                Log::error("[GenerateMonthlyInvoices] Tenant {$tenant->id} failed: " . $e->getMessage());
                $this->totalErrors++;
            } finally {
                tenancy()->end();
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // ── Summary table ───────────────────────────────────────────────────
        $this->table(
            ['Metric', 'Count'],
            [
                ['Tenants processed',   $this->tenantsRun],
                ['Invoices created',    $this->totalCreated],
                ['Students skipped',    $this->totalSkipped . ' (already had invoice)'],
                ['Errors',              $this->totalErrors],
            ]
        );

        if ($isDry) {
            $this->newLine();
            $this->warn('  DRY RUN complete — zero data was written.');
        } else {
            $this->newLine();
            $this->info("  ✓ Done. {$this->totalCreated} draft invoice(s) created across {$this->tenantsRun} tenant(s).");
            $this->line('  Invoices are in DRAFT status. Go to Finance → Invoices to review and publish them.');
        }

        return 0;
    }

    // ── Process a single tenant ─────────────────────────────────────────────

    private function processTenant(Tenant $tenant, int $bsMonth, int $bsYear, string $bsMonthName, bool $isDry): void
    {
        $session = AcademicSessionModel::getCurrent();
        if (!$session) {
            $this->warn("  [{$tenant->name}] No current academic session — skipping.");
            return;
        }

        // Find the payment period matching this BS month
        $period = PaymentPeriod::forSession($session->id)
            ->monthly()
            ->where('month_number', $bsMonth)
            ->first();

        if (!$period) {
            // Try matching by name (e.g. "Jestha")
            $period = PaymentPeriod::forSession($session->id)
                ->where('name', $bsMonthName)
                ->first();
        }

        // Is this the first month of the academic year? (Baisakh = BS month 1 / sort_order 1)
        $isFirstMonth = ($bsMonth === 1) || ($period && $period->sort_order === 1);

        // Get all active students with a class
        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->whereNotNull('class_id')
            ->get(['id', 'name', 'class_id', 'section_id']);

        if ($students->isEmpty()) {
            return;
        }

        $created = 0;
        $skipped = 0;

        foreach ($students as $student) {
            try {
                // Skip if already has invoice for this period + session
                $alreadyExists = Invoice::forStudent($student->id)
                    ->forSession($session->id)
                    ->when($period, fn ($q) => $q->where('payment_period_id', $period?->id))
                    ->where('status', '!=', 'cancelled')
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;
                    continue;
                }

                if ($isDry) {
                    $created++;
                    continue;
                }

                DB::transaction(function () use ($student, $session, $period, $isFirstMonth, &$created) {
                    // Create the draft invoice
                    $invoice = Invoice::create([
                        'invoice_no'          => $this->generateInvoiceNo($session->id),
                        'student_id'          => $student->id,
                        'class_id'            => $student->class_id,
                        'academic_session_id' => $session->id,
                        'fiscal_year_id'      => null,
                        'payment_period_id'   => $period?->id,
                        'status'              => 'draft',
                        'subtotal'            => 0,
                        'discount_total'      => 0,
                        'net_amount'          => 0,
                        'paid_amount'         => 0,
                        'balance'             => 0,
                        'due_date'            => $period?->due_date,
                        'created_by'          => null,
                    ]);

                    $sort   = 0;
                    $total  = 0;

                    // Load fee structure for this class + session
                    $matrixEntries = FeeStructureMatrix::forSession($session->id)
                        ->forClass($student->class_id)
                        ->whereNull('section_id')
                        ->whereNull('payment_period_id')
                        ->with('feeType')
                        ->get();

                    foreach ($matrixEntries as $entry) {
                        $feeType = $entry->feeType;
                        if (!$feeType || $feeType->is_delete || !$feeType->status) {
                            continue;
                        }

                        // MONTHLY fees → include every month
                        $isMonthly = in_array($feeType->frequency, ['monthly', 'quarterly'])
                            && $feeType->is_recurring;

                        // YEARLY fees → only in the first month of the academic year
                        $isYearly = $feeType->frequency === 'yearly'
                            && $feeType->is_recurring
                            && $isFirstMonth;

                        // ONE-TIME fees → never auto-add in recurring (add manually)
                        if (!$isMonthly && !$isYearly) {
                            continue;
                        }

                        $amount = (float) $entry->amount;
                        if ($amount <= 0) continue;

                        InvoiceLine::create([
                            'fee_invoice_id'   => $invoice->id,
                            'fee_type_id'      => $feeType->id,
                            'description'      => $feeType->name,
                            'quantity'         => 1,
                            'unit_amount'      => $amount,
                            'discount_amount'  => 0,
                            'net_amount'       => $amount,
                            'sort_order'       => $sort++,
                            'line_type'        => 'regular',
                            'payment_period_id'=> $period?->id,
                        ]);

                        $total += $amount;
                    }

                    // Update invoice totals
                    $total = round($total, 2);
                    $invoice->update([
                        'subtotal'   => $total,
                        'net_amount' => $total,
                        'balance'    => $total,
                    ]);

                    // Skip if no lines were added (no fee structure set up for this class)
                    if ($sort === 0) {
                        $invoice->delete();
                        return;
                    }

                    $created++;
                });

            } catch (\Throwable $e) {
                Log::warning("[GenerateMonthlyInvoices] Student #{$student->id} in tenant {$tenant->id}: " . $e->getMessage());
                $this->totalErrors++;
            }
        }

        $this->totalCreated += $created;
        $this->totalSkipped += $skipped;

        $periodLabel = $period ? $period->name : "BS Month #{$bsMonth}";
        $this->line("  <fg=white>[{$tenant->name}]</> {$periodLabel} → <fg=green>+{$created} created</>, <fg=yellow>{$skipped} skipped</>.");
    }

    // ── Generate a unique invoice number ────────────────────────────────────

    private function generateInvoiceNo(int $sessionId): string
    {
        $prefix = \App\Models\Finance\FeeConfig::get('invoice_prefix', 'INV');
        $year   = now()->format('Y');
        $latest = Invoice::withoutGlobalScope('tenant')
            ->where('invoice_no', 'like', "{$prefix}-{$year}-%")
            ->lockForUpdate()
            ->max('invoice_no');

        $next = $latest
            ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1
            : 1;

        return "{$prefix}-{$year}-" . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
