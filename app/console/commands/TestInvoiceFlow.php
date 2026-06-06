<?php

namespace App\Console\Commands;

use App\Models\Finance\Invoice;
use App\Models\FeeType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestInvoiceFlow extends Command
{
    protected $signature   = 'finance:test {--tenant=af2d6564-1bc1-455c-9421-0a25d41311db}';
    protected $description = 'Test the complete invoice flow: create → add line → publish → pay';

    public function handle(InvoiceService $invSvc, PaymentService $paySvc): int
    {
        $tenant = Tenant::find($this->option('tenant'));
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }

        tenancy()->initialize($tenant);
        $this->info("Tenant: {$tenant->name}");

        // Pick a student with a class
        $student = User::where('user_type', 3)->where('is_delete', 0)->whereNotNull('class_id')->first();
        if (!$student) { $this->error('No students with class found.'); return 1; }
        $this->line("Student: {$student->name} (ID {$student->id}, class_id={$student->class_id})");

        // Pick a fee type
        $feeType = FeeType::where('is_delete', 0)->where('status', 1)->where('amount', '>', 0)->first();
        if (!$feeType) { $this->error('No active fee types with amount found.'); return 1; }
        $this->line("Fee Type: {$feeType->name} Rs.{$feeType->amount}");

        DB::beginTransaction();
        try {
            // 1. Create draft
            $invoice = $invSvc->createDraft($student->id);
            $this->info("1. Created draft: {$invoice->invoice_no}");

            // 2. Add line
            $line = $invSvc->addLine($invoice->id, $feeType->id);
            $invoice->refresh();
            $this->info("2. Added line: Rs.{$line->net_amount} | Invoice net: Rs.{$invoice->net_amount}");

            // 3. Publish
            $published = $invSvc->publish($invoice->id);
            $this->info("3. Published: {$published->invoice_no} status={$published->status}");
            $this->line("   Journal Entry: " . ($published->journal_entry_id ? "ID #{$published->journal_entry_id} ✓" : "MISSING ✗"));

            // 4. Collect payment
            $payment = $paySvc->processPayment($published->id, (float)$published->balance, 'cash');
            $published->refresh();
            $this->info("4. Payment: {$payment->receipt_no} Rs.{$payment->amount}");
            $this->line("   Invoice after payment: status={$published->status}, balance=Rs.{$published->balance}");

            $this->newLine();
            $this->info('✓ Full invoice flow PASSED');

            DB::rollBack(); // Don't save test data
            $this->line('(Test data rolled back — nothing saved to DB)');

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('FAILED: ' . $e->getMessage());
            $this->line($e->getFile() . ':' . $e->getLine());
            return 1;
        }

        tenancy()->end();
        return 0;
    }
}
