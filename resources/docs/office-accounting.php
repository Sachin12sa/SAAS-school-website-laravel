<?php

/* Office Accounting — transcribed from Documantation/FEE/office_accounting_user_guide.py */

return [
    'intro' => 'Office Accounting is your school\'s general bookkeeping — everything beyond student fees and salaries: utility bills, purchases, grants, donations, rent, miscellaneous income. It records each transaction against a ledger account, tracks your cash and bank balances, and produces real financial statements. Crucially, it <b>consolidates</b> automatically with Fee Management and Payroll, so the Income Statement and Cash Position show your <i>whole</i> school\'s finances in one place.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview — Where Office Accounting Fits', 'blocks' => [
            ['p', 'Office Accounting is enabled by the <b>Office Accounting</b> feature and is reached from the Finance workspace. Think of it as three layers working together:'],
            ['table', ['Layer', 'Feeds the ledger with…'], [
                ['Fee Management', 'Student fee income (invoices & receipts).'],
                ['Payroll', 'Salary expense when a payroll run is posted.'],
                ['Office Accounting', 'Everything else — direct income and expense vouchers you enter here.'],
            ]],
            ['p', 'All three post into one shared double-entry ledger, so the consolidated reports (Income Statement, Cash Flow, General Ledger) reflect the complete picture without you copying numbers between modules.'],
            ['note', 'info', '<b>You do not need accounting training.</b> You record money in and money out against simple, named heads; Shikshara handles the debits and credits so the books always balance.'],
        ]],
        ['id' => 'accounts-heads', 'title' => 'Chart of Accounts & Voucher Heads', 'blocks' => [
            ['p', 'Two definitions drive everything. Set them up once, review occasionally.'],
            ['steps', [
                '<b>Office Accounts</b> — Office Accounting → <b>Accounts</b>. These are your money locations and ledger accounts: Cash in Hand, each Bank account, and income/expense heads. Add, edit or remove as needed.',
                '<b>Voucher Heads</b> — Office Accounting → <b>Voucher Heads</b>. A voucher head is the <i>reason</i> for a transaction — e.g. <i>Electricity</i>, <i>Stationery</i>, <i>Donation</i>, <i>Bus Fuel</i>. Grouping by head is what makes the expense/income reports meaningful.',
            ]],
            ['note', 'tip', '<b>Heads = your report categories.</b> When you later ask "how much did we spend on maintenance this term?", the answer is only as good as your voucher heads. A short, clear list of heads beats dozens of overlapping ones.'],
        ]],
        ['id' => 'income-expenses', 'title' => 'Recording Income & Expenses', 'blocks' => [
            ['p', 'Day-to-day you record two kinds of transactions: money coming in (<b>Deposits / Income</b>) and money going out (<b>Expenses</b>).'],
            ['steps', [
                '<b>Choose the type</b> — Office Accounting → <b>Deposits</b> (income) or <b>Expenses</b>.',
                '<b>Enter the voucher</b> — pick the voucher head, the account (which cash/bank it hit), amount, date, a reference (bill/receipt no.) and a note.',
                '<b>Save</b> — the transaction posts to the ledger immediately and your cash/bank balance updates.',
                '<b>Review the list</b> — Office Accounting → <b>Transactions</b> shows every voucher with filters by date, head and account.',
            ]],
            ['note', 'tip', 'Record expenses as they happen rather than in a month-end rush — the Cash & Bank Position is only accurate if entries are current.'],
        ]],
        ['id' => 'cash-bank', 'title' => 'Cash & Bank Position', 'blocks' => [
            ['p', 'Office Accounting → <b>Cash / Bank Position</b> shows the live balance of every cash drawer and bank account — opening balance, money in, money out, and the closing balance. This is your "how much do we actually have right now" screen.'],
            ['note', 'success', '<b>Reconcile against the bank:</b> compare the Bank Position closing figure to your real bank statement at month-end. A mismatch points to a missing or mis-keyed voucher — find and fix it before closing the period.'],
        ]],
        ['id' => 'general-ledger', 'title' => 'The General Ledger', 'blocks' => [
            ['p', 'Office Accounting → <b>General Ledger</b> is the complete, account-by-account record of every posting — from fees, payroll and office vouchers combined. Pick any account to see its running balance and drill into the individual entries behind any number on a report.'],
            ['note', 'success', 'The General Ledger is the single source of truth. Every figure on the Income Statement, Cash Flow or Balance Sheet can be traced back to ledger entries here — useful during an audit or board review.'],
        ]],
        ['id' => 'statements', 'title' => 'Financial Statements', 'blocks' => [
            ['table', ['Statement', 'What it tells you'], [
                ['Income Statement', 'Total income vs total expense over a period — your surplus or deficit. Pulls in fee income and posted payroll automatically.'],
                ['Cash Flow', 'How cash actually moved — useful to spot a healthy P&L hiding a cash crunch.'],
                ['Cash / Bank Position', 'Closing balances of each account right now.'],
                ['Advanced Report', 'A flexible, filterable report builder for custom finance questions across heads, accounts and dates.'],
            ]],
            ['note', 'warning', 'Statements respect the <b>fiscal year</b> and date range you select. Lock a fiscal year (in Finance → Fiscal Years) once it is reported so the statements for that year can never silently change.'],
        ]],
        ['id' => 'command-center', 'title' => 'The Command Center', 'blocks' => [
            ['p', 'Office Accounting → <b>Command Center</b> (and the Dashboard) give an at-a-glance summary: income vs expense this month, top expense heads, cash and bank balances, and recent transactions. It is the fastest way to take the financial pulse of the school each morning.'],
            ['note', 'tip', '<b>One number that matters:</b> watch the month\'s surplus/deficit trend on the Command Center. A widening deficit is the earliest warning sign — long before the bank balance runs low.'],
        ]],
        ['id' => 'faq', 'title' => 'FAQ & Troubleshooting', 'blocks' => [
            ['p', '<b>Q: Do I re-enter fee income here?</b>'],
            ['note', 'info', 'No. Student fee receipts post to the ledger from Fee Management automatically. Only record income that is <b>not</b> fees here (grants, donations, hall rent, etc.).'],
            ['p', '<b>Q: Salaries are not showing in my Income Statement.</b>'],
            ['note', 'warning', 'A payroll run only hits the ledger when you <b>Post to Ledger</b> (Payroll → Runs). Approve and post the run, then the salary expense appears here.'],
            ['p', '<b>Q: My Bank Position does not match the real bank.</b>'],
            ['note', 'warning', 'Almost always a missing or duplicated voucher. Use the General Ledger for that bank account and compare line by line against the statement.'],
            ['p', '<b>Q: Can I delete a wrong expense?</b>'],
            ['note', 'info', 'Edit or reverse it rather than deleting, so the audit trail stays complete. Reversals keep the books honest and explain what happened.'],
            ['p', '<b>Q: Who can see Office Accounting?</b>'],
            ['note', 'success', 'Admins and accountants with the office-accounting / finance-workspace permission. Teachers, students and parents have no access to these screens.'],
        ]],
    ],
];
