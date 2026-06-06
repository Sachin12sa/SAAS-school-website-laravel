<?php

namespace App\Services\Finance;

use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\Invoice;
use App\Models\Finance\OpeningBalance;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OpeningBalanceService
{
    public function __construct(private AccountingService $accounting) {}

    /**
     * Import/update opening balance for a single student.
     *
     * Debit (arrears):  DR Accounts Receivable (1100) / CR Opening Balance Equity (3000)
     * Credit (advance): DR Cash on Hand (1000)          / CR Unapplied Advance Deposits (2000)
     */
    public function importForStudent(
        int $studentId,
        int $sessionId,
        float $debit = 0,
        float $credit = 0,
        ?string $sourceDescription = null,
    ): OpeningBalance {
        if ($debit < 0 || $credit < 0) {
            throw new \InvalidArgumentException('Opening balance amounts cannot be negative.');
        }

        return DB::transaction(function () use ($studentId, $sessionId, $debit, $credit, $sourceDescription) {
            // Find or create the record
            $existing = OpeningBalance::where('student_id', $studentId)
                ->where('academic_session_id', $sessionId)
                ->first();

            $journalEntryId = null;

            // Only post a new JE if values actually changed
            $hasDebit  = $debit  > 0;
            $hasCredit = $credit > 0;
            $changed   = !$existing || abs($existing->opening_debit - $debit) > 0.001 || abs($existing->opening_credit - $credit) > 0.001;

            if ($changed && ($hasDebit || $hasCredit)) {
                $jLines = [];

                if ($hasDebit) {
                    $receivableId = ChartOfAccount::byCode('1100')->value('id')
                        ?? throw new \RuntimeException('Account 1100 not found. Run finance:seed-defaults.');
                    $equityId = ChartOfAccount::byCode('3000')->value('id')
                        ?? throw new \RuntimeException('Account 3000 not found. Run finance:seed-defaults.');
                    $jLines[] = ['account_id' => $receivableId, 'debit' => $debit,  'credit' => 0,      'description' => 'Opening arrears'];
                    $jLines[] = ['account_id' => $equityId,     'debit' => 0,       'credit' => $debit, 'description' => 'Opening balance equity'];
                }

                if ($hasCredit) {
                    $cashId     = ChartOfAccount::byCode('1000')->value('id')
                        ?? throw new \RuntimeException('Account 1000 not found. Run finance:seed-defaults.');
                    $advanceId  = ChartOfAccount::byCode('2000')->value('id')
                        ?? throw new \RuntimeException('Account 2000 not found. Run finance:seed-defaults.');
                    $jLines[] = ['account_id' => $cashId,    'debit' => $credit, 'credit' => 0,       'description' => 'Opening advance received'];
                    $jLines[] = ['account_id' => $advanceId, 'debit' => 0,       'credit' => $credit, 'description' => 'Opening advance liability'];
                }

                if (!empty($jLines)) {
                    $je = $this->accounting->createEntry(
                        now(),
                        "Opening balance — Student #{$studentId} — Session #{$sessionId}",
                        $jLines,
                    );
                    $journalEntryId = $je->id;
                }
            }

            $data = [
                'student_id'          => $studentId,
                'academic_session_id' => $sessionId,
                'opening_debit'       => $debit,
                'opening_credit'      => $credit,
                'source_description'  => $sourceDescription,
                'created_by'          => auth()->id(),
                'verified'            => false,
            ];
            if ($journalEntryId) {
                $data['journal_entry_id'] = $journalEntryId;
            }

            return OpeningBalance::updateOrCreate(
                ['student_id' => $studentId, 'academic_session_id' => $sessionId],
                $data,
            );
        });
    }

    /**
     * Auto-generate opening balances for a new session from the previous session's
     * unpaid invoice balances. Each student's outstanding balance becomes opening_debit.
     */
    public function generateFromPreviousSession(int $fromSessionId, int $toSessionId): int
    {
        $count = 0;

        // Get all students who have unpaid invoices in the previous session
        $unpaidInvoices = Invoice::forSession($fromSessionId)
            ->unpaid()
            ->selectRaw('student_id, SUM(balance) as total_balance')
            ->groupBy('student_id')
            ->get();

        DB::transaction(function () use ($unpaidInvoices, $toSessionId, &$count) {
            foreach ($unpaidInvoices as $row) {
                if ((float) $row->total_balance <= 0) {
                    continue;
                }

                $this->importForStudent(
                    studentId:         $row->student_id,
                    sessionId:         $toSessionId,
                    debit:             (float) $row->total_balance,
                    credit:            0,
                    sourceDescription: "Carried forward from session #{$fromSessionId}",
                );
                $count++;
            }
        });

        return $count;
    }

    /**
     * Bulk import from a CSV file.
     * CSV format: student_id, opening_debit, opening_credit, description
     */
    public function importFromCsv(UploadedFile $file, int $sessionId): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle); // skip header row

        $results = ['success' => 0, 'skipped' => 0, 'errors' => []];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }

            [$studentId, $debit] = $row;
            $credit      = $row[2] ?? 0;
            $description = $row[3] ?? null;

            // Validate student exists
            if (!User::where('id', $studentId)->where('user_type', 3)->exists()) {
                $results['errors'][] = "Row: student_id={$studentId} not found or not a student";
                $results['skipped']++;
                continue;
            }

            try {
                $this->importForStudent(
                    (int) $studentId,
                    $sessionId,
                    (float) ($debit ?: 0),
                    (float) ($credit ?: 0),
                    $description,
                );
                $results['success']++;
            } catch (\Throwable $e) {
                $results['errors'][] = "student_id={$studentId}: " . $e->getMessage();
                $results['skipped']++;
            }
        }

        fclose($handle);
        return $results;
    }

    /**
     * Get all opening balances for a session, grouped by class for the ledger sheet.
     */
    public function getLedgerForSession(int $sessionId, ?int $classId = null): Collection
    {
        $query = OpeningBalance::forSession($sessionId)
            ->with(['student:id,name,admission_number,class_id,section_id', 'student.myClass:id,name'])
            ->orderBy('student_id');

        if ($classId) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        return $query->get();
    }

    /**
     * Mark a batch of opening balances as verified.
     */
    public function verify(array $ids): int
    {
        return OpeningBalance::whereIn('id', $ids)->update(['verified' => true]);
    }
}
