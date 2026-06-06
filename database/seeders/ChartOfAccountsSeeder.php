<?php

namespace Database\Seeders;

use App\Models\Finance\ChartOfAccount;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (!tenancy()->initialized) {
            $this->command?->error('This seeder must run inside a tenant context.');
            return;
        }

        $accounts = self::accountDefinitions();
        $created = 0;

        foreach ($accounts as $account) {
            // Idempotent: only create if this code doesn't already exist for the tenant.
            $exists = ChartOfAccount::where('code', $account['code'])->exists();
            if ($exists) {
                continue;
            }

            ChartOfAccount::create([
                'code'      => $account['code'],
                'name'      => $account['name'],
                'type'      => $account['type'],
                'parent_id' => null,
                'is_system' => true,
                'is_active' => true,
            ]);
            $created++;
        }

        $this->command?->info("Chart of Accounts: {$created} new account(s) seeded (" . count($accounts) . ' total defined).');
    }

    /**
     * The full school chart of accounts.
     * Cash-basis friendly: covers cash/bank, receivables, payables,
     * every revenue source and every expense category a school incurs.
     */
    public static function accountDefinitions(): array
    {
        return [
            // ── ASSETS (1xxx) ────────────────────────────────────────────────
            ['code' => '1000', 'name' => 'Cash on Hand',                       'type' => 'asset'],
            ['code' => '1010', 'name' => 'Bank Account',                       'type' => 'asset'],
            ['code' => '1020', 'name' => 'Gateway Clearing - Khalti',          'type' => 'asset'],
            ['code' => '1021', 'name' => 'Gateway Clearing - eSewa',           'type' => 'asset'],
            ['code' => '1022', 'name' => 'Gateway Clearing - ConnectIPS',      'type' => 'asset'],
            ['code' => '1100', 'name' => 'Accounts Receivable - Student Fees', 'type' => 'asset'],
            ['code' => '1200', 'name' => 'Inventory & Supplies on Hand',       'type' => 'asset'],
            ['code' => '1300', 'name' => 'Staff Advances & Loans',             'type' => 'asset'],
            ['code' => '1500', 'name' => 'Fixed Assets - Equipment',           'type' => 'asset'],
            ['code' => '1510', 'name' => 'Fixed Assets - Furniture',           'type' => 'asset'],
            ['code' => '1520', 'name' => 'Fixed Assets - Vehicles',            'type' => 'asset'],

            // ── LIABILITIES (2xxx) ───────────────────────────────────────────
            ['code' => '2000', 'name' => 'Unapplied Advance Deposits',         'type' => 'liability'],
            ['code' => '2100', 'name' => 'Salary Payable',                     'type' => 'liability'],
            ['code' => '2110', 'name' => 'Statutory Deductions Payable (PF/SSF/Tax)', 'type' => 'liability'],
            ['code' => '2200', 'name' => 'Accounts Payable - Suppliers',       'type' => 'liability'],

            // ── EQUITY (3xxx) ────────────────────────────────────────────────
            ['code' => '3000', 'name' => 'Opening Balance Equity',            'type' => 'equity'],
            ['code' => '3100', 'name' => 'Retained Surplus',                  'type' => 'equity'],

            // ── REVENUE (4xxx) ───────────────────────────────────────────────
            ['code' => '4000', 'name' => 'Fee Revenue - Tuition & Academic',  'type' => 'revenue'],
            ['code' => '4010', 'name' => 'Discount Given',                    'type' => 'revenue'],
            ['code' => '4020', 'name' => 'Late Fee Revenue',                  'type' => 'revenue'],
            ['code' => '4030', 'name' => 'Hostel Revenue',                    'type' => 'revenue'],
            ['code' => '4040', 'name' => 'Transport Revenue',                 'type' => 'revenue'],
            ['code' => '4050', 'name' => 'Coaching Revenue',                  'type' => 'revenue'],
            ['code' => '4060', 'name' => 'Canteen & Inventory Sales',         'type' => 'revenue'],
            ['code' => '4100', 'name' => 'Donations & Grants',                'type' => 'revenue'],
            ['code' => '4900', 'name' => 'Other / Miscellaneous Income',      'type' => 'revenue'],

            // ── EXPENSES (5xxx) ──────────────────────────────────────────────
            ['code' => '5000', 'name' => 'Salaries & Wages',                  'type' => 'expense'],
            ['code' => '5010', 'name' => 'Staff Benefits & Bonus',            'type' => 'expense'],
            ['code' => '5100', 'name' => 'Rent',                              'type' => 'expense'],
            ['code' => '5110', 'name' => 'Electricity & Utilities',           'type' => 'expense'],
            ['code' => '5120', 'name' => 'Water',                             'type' => 'expense'],
            ['code' => '5130', 'name' => 'Internet & Telephone',              'type' => 'expense'],
            ['code' => '5200', 'name' => 'Teaching Materials & Supplies',     'type' => 'expense'],
            ['code' => '5210', 'name' => 'Office Supplies & Stationery',      'type' => 'expense'],
            ['code' => '5220', 'name' => 'Inventory / Purchases',             'type' => 'expense'],
            ['code' => '5300', 'name' => 'Repairs & Maintenance',             'type' => 'expense'],
            ['code' => '5310', 'name' => 'Transport & Fuel',                  'type' => 'expense'],
            ['code' => '5400', 'name' => 'Marketing & Advertising',           'type' => 'expense'],
            ['code' => '5500', 'name' => 'Events & Functions',                'type' => 'expense'],
            ['code' => '5600', 'name' => 'Examination Expenses',              'type' => 'expense'],
            ['code' => '5700', 'name' => 'Bank Charges & Fees',               'type' => 'expense'],
            ['code' => '5800', 'name' => 'Bad Debt Expense',                  'type' => 'expense'],
            ['code' => '5900', 'name' => 'Other / Miscellaneous Expense',     'type' => 'expense'],
        ];
    }
}
